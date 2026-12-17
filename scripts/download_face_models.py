import hashlib
import os
import sys
import tempfile
import urllib.request


MODELS = {
    "face_detection_yunet_2023mar.onnx": {
        "url": "https://github.com/opencv/opencv_zoo/raw/refs/heads/main/models/face_detection_yunet/face_detection_yunet_2023mar.onnx",
        "sha256": "8f2383e4dd3cfbb4553ea8718107fc0423210dc964f9f4280604804ed2552fa4",
    },
    "face_recognition_sface_2021dec.onnx": {
        "url": "https://github.com/opencv/opencv_zoo/raw/refs/heads/main/models/face_recognition_sface/face_recognition_sface_2021dec.onnx",
        "sha256": "0ba9fbfa01b5270c96627c4ef784da859931e02f04419c829e83484087c34e79",
    },
}


def sha256_file(path):
    digest = hashlib.sha256()
    with open(path, "rb") as model_file:
        for chunk in iter(lambda: model_file.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def download_model(name, details, destination):
    if os.path.exists(destination) and sha256_file(destination) == details["sha256"]:
        print(f"{name}: already verified")
        return

    directory = os.path.dirname(destination)
    os.makedirs(directory, exist_ok=True)
    temporary_path = None

    try:
        with tempfile.NamedTemporaryFile(dir=directory, delete=False) as temporary_file:
            temporary_path = temporary_file.name
            request = urllib.request.Request(
                details["url"],
                headers={"User-Agent": "presensi-karyawan-face-model-installer"},
            )
            with urllib.request.urlopen(request, timeout=60) as response:
                while True:
                    chunk = response.read(1024 * 1024)
                    if not chunk:
                        break
                    temporary_file.write(chunk)

        if sha256_file(temporary_path) != details["sha256"]:
            raise RuntimeError(f"Checksum verification failed for {name}.")

        os.replace(temporary_path, destination)
        print(f"{name}: downloaded and verified")
    finally:
        if temporary_path and os.path.exists(temporary_path):
            os.remove(temporary_path)


def main():
    if len(sys.argv) != 2:
        print("Usage: python scripts/download_face_models.py <private-model-directory>", file=sys.stderr)
        return 2

    model_directory = os.path.abspath(sys.argv[1])
    for model_name, model_details in MODELS.items():
        download_model(
            model_name,
            model_details,
            os.path.join(model_directory, model_name),
        )

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
