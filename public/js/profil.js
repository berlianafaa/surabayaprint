document.addEventListener('DOMContentLoaded', function () {
    const modalElement = document.getElementById('profileEditModal');
    if (!modalElement || typeof bootstrap === 'undefined') {
        return;
    }

    const modal = new bootstrap.Modal(modalElement);

    document.querySelectorAll('[data-profile-edit]').forEach(function (button) {
        button.addEventListener('click', function () {
            modal.show();
        });
    });

    const photoInput = document.getElementById('profilePhotoInput');
    const avatar = document.getElementById('profileAvatar');

    if (photoInput && avatar) {
        photoInput.addEventListener('change', function () {
            const file = photoInput.files[0];
            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            const reader = new FileReader();
            reader.onload = function (event) {
                avatar.textContent = '';
                avatar.style.backgroundImage = 'url("' + event.target.result + '")';
                avatar.style.backgroundSize = 'cover';
                avatar.style.backgroundPosition = 'center';
            };
            reader.readAsDataURL(file);
        });
    }
});