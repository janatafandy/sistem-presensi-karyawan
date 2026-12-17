<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use JsonException;
use RuntimeException;
use Symfony\Component\Process\Process;

class FaceVerificationService
{
    public function createTemplate(UploadedFile $photo): ?array
    {
        $result = $this->run('enroll', $photo);

        if (in_array($result['status'] ?? null, ['no_face', 'multiple_faces'], true)) {
            return null;
        }

        if (($result['status'] ?? null) !== 'ok' || ! is_array($result['feature'] ?? null)) {
            throw new RuntimeException('Face enrollment returned an invalid response.');
        }

        return $result['feature'];
    }

    public function matches(UploadedFile $photo, array $template): bool
    {
        $result = $this->run('verify', $photo, $template);

        if (in_array($result['status'] ?? null, ['no_face', 'multiple_faces', 'mismatch'], true)) {
            return false;
        }

        if (($result['status'] ?? null) !== 'match') {
            throw new RuntimeException('Face verification returned an invalid response.');
        }

        return true;
    }

    private function run(string $action, UploadedFile $photo, ?array $template = null): array
    {
        $process = new Process([
            config('face.python_command'),
            base_path('scripts/verify_face.py'),
            '--action',
            $action,
            '--image',
            $photo->getPathname(),
            '--model-directory',
            config('face.model_directory'),
        ]);
        $environment = [
            'PYTHONHASHSEED' => (string) random_int(1, 4294967295),
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            $systemRoot = getenv('SystemRoot') ?: getenv('WINDIR');
            if (is_string($systemRoot) && $systemRoot !== '') {
                $environment['SystemRoot'] = $systemRoot;
            }
        }

        $process->setEnv($environment);
        $process->setTimeout(30);

        if ($template !== null) {
            try {
                $process->setInput(json_encode($template, JSON_THROW_ON_ERROR));
            } catch (JsonException $exception) {
                throw new RuntimeException('Saved face template could not be encoded.', previous: $exception);
            }
        }

        $process->run();

        if (! $process->isSuccessful()) {
            Log::error('Local face verification process failed.', [
                'exit_code' => $process->getExitCode(),
                'error' => $process->getErrorOutput(),
            ]);

            throw new RuntimeException('Local face verification is unavailable.');
        }

        try {
            $result = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Local face verification returned invalid JSON.', previous: $exception);
        }

        if (! is_array($result)) {
            throw new RuntimeException('Local face verification returned an invalid response.');
        }

        return $result;
    }
}
