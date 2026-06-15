document.addEventListener('DOMContentLoaded', function () {
    var printButton = document.querySelector('[data-print-page]');

    if (!printButton) {
        return;
    }

    printButton.addEventListener('click', function () {
        window.print();
    });
});
