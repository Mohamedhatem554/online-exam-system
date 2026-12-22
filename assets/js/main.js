// main.js - small helpers used on every page

// Ask "Are you sure?" before submitting any form that has a data-confirm message.
// Example: <form data-confirm="Delete this question?">
var confirmForms = document.querySelectorAll('form[data-confirm]');

for (var i = 0; i < confirmForms.length; i++) {
    confirmForms[i].addEventListener('submit', function (event) {
        var message = this.getAttribute('data-confirm');
        if (!confirm(message)) {
            event.preventDefault();   // stop the form if the user clicks Cancel
        }
    });
}
