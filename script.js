const videoInput = document.querySelector("#videoInput");
const dropZone = document.querySelector("#dropZone");
const preview = document.querySelector("#preview");
const videoPreview = document.querySelector("#videoPreview");
const fileName = document.querySelector("#fileName");
const fileSize = document.querySelector("#fileSize");
const removeButton = document.querySelector("#removeButton");
const errorMessage = document.querySelector("#errorMessage");

const MAX_FILE_SIZE = 100 * 1024 * 1024;
let objectUrl = null;

function formatBytes(bytes) {
  if (bytes === 0) return "0 Bytes";

  const units = ["Bytes", "KB", "MB", "GB"];
  const unitIndex = Math.floor(Math.log(bytes) / Math.log(1024));
  const value = bytes / 1024 ** unitIndex;

  return `${value.toFixed(unitIndex === 0 ? 0 : 1)} ${units[unitIndex]}`;
}

function clearVideo() {
  if (objectUrl) {
    URL.revokeObjectURL(objectUrl);
    objectUrl = null;
  }

  videoPreview.removeAttribute("src");
  videoPreview.load();
  videoInput.value = "";
  preview.hidden = true;
  errorMessage.textContent = "";
}

function showVideo(file) {
  errorMessage.textContent = "";

  if (!file.type.startsWith("video/")) {
    errorMessage.textContent = "Please choose a valid video file.";
    videoInput.value = "";
    return;
  }

  if (file.size > MAX_FILE_SIZE) {
    errorMessage.textContent =
      "This video is larger than the 100 MB upload limit.";
    videoInput.value = "";
    return;
  }

  if (objectUrl) {
    URL.revokeObjectURL(objectUrl);
  }

  objectUrl = URL.createObjectURL(file);
  videoPreview.src = objectUrl;
  fileName.textContent = file.name;
  fileSize.textContent = formatBytes(file.size);
  preview.hidden = false;
  videoPreview.load();
}

videoInput.addEventListener("change", (event) => {
  const [file] = event.target.files;
  if (file) showVideo(file);
});

removeButton.addEventListener("click", clearVideo);

["dragenter", "dragover"].forEach((eventName) => {
  dropZone.addEventListener(eventName, (event) => {
    event.preventDefault();
    dropZone.classList.add("is-dragging");
  });
});

["dragleave", "drop"].forEach((eventName) => {
  dropZone.addEventListener(eventName, (event) => {
    event.preventDefault();
    dropZone.classList.remove("is-dragging");
  });
});

dropZone.addEventListener("drop", (event) => {
  const [file] = event.dataTransfer.files;
  if (file) showVideo(file);
});
