document.addEventListener("DOMContentLoaded", function () {
    const hashCodes = document.querySelectorAll(".hash-code");
    hashCodes.forEach(function (el) {
        el.title = "SHA-256 Checksum (ISO 15489 Integrity)";
    });
});
