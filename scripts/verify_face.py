import argparse
import json
import os
import sys

import cv2
import numpy as np


COSINE_THRESHOLD = 0.363


def load_image(path):
    image_bytes = np.fromfile(path, dtype=np.uint8)
    image = cv2.imdecode(image_bytes, cv2.IMREAD_COLOR)

    if image is None:
        raise ValueError("The uploaded image could not be decoded.")

    height, width = image.shape[:2]
    largest_dimension = max(height, width)
    if largest_dimension > 1280:
        scale = 1280 / largest_dimension
        image = cv2.resize(
            image,
            (round(width * scale), round(height * scale)),
            interpolation=cv2.INTER_AREA,
        )

    return image


def create_engines(model_directory, image_shape):
    detector_model = os.path.join(
        model_directory,
        "face_detection_yunet_2023mar.onnx",
    )
    recognizer_model = os.path.join(
        model_directory,
        "face_recognition_sface_2021dec.onnx",
    )

    for model_path in (detector_model, recognizer_model):
        if not os.path.isfile(model_path):
            raise FileNotFoundError(f"Required face model not found: {model_path}")

    height, width = image_shape[:2]
    detector = cv2.FaceDetectorYN_create(
        detector_model,
        "",
        (width, height),
        0.9,
        0.3,
        5000,
    )
    recognizer = cv2.FaceRecognizerSF_create(recognizer_model, "")
    return detector, recognizer


def extract_feature(image, detector, recognizer):
    detector.setInputSize((image.shape[1], image.shape[0]))
    _, faces = detector.detect(image)

    if faces is None or len(faces) == 0:
        return {"status": "no_face"}
    if len(faces) != 1:
        return {"status": "multiple_faces"}

    aligned_face = recognizer.alignCrop(image, faces[0])
    feature = recognizer.feature(aligned_face)

    return {
        "status": "ok",
        "feature": feature.flatten().astype(float).tolist(),
    }


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--action", choices=("enroll", "verify"), required=True)
    parser.add_argument("--image", required=True)
    parser.add_argument("--model-directory", required=True)
    arguments = parser.parse_args()

    image = load_image(arguments.image)
    detector, recognizer = create_engines(arguments.model_directory, image.shape)
    result = extract_feature(image, detector, recognizer)

    if result["status"] != "ok" or arguments.action == "enroll":
        print(json.dumps(result, separators=(",", ":")))
        return 0

    template = json.load(sys.stdin)
    if not isinstance(template, list) or not template:
        raise ValueError("The saved face template is invalid.")

    saved_feature = np.asarray(template, dtype=np.float32).reshape(1, -1)
    current_feature = np.asarray(result["feature"], dtype=np.float32).reshape(1, -1)
    if saved_feature.shape != current_feature.shape:
        raise ValueError("The saved face template has an incompatible format.")

    similarity = recognizer.match(
        current_feature,
        saved_feature,
        cv2.FaceRecognizerSF_FR_COSINE,
    )
    print(json.dumps(
        {"status": "match" if similarity >= COSINE_THRESHOLD else "mismatch"},
        separators=(",", ":"),
    ))
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except Exception as error:
        print(f"Face verification failed: {error}", file=sys.stderr)
        raise SystemExit(1)
