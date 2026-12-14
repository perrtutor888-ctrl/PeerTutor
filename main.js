document.querySelectorAll(".delete-form").forEach(form => {
    form.addEventListener("submit", event => {
        const confirmed = confirm(
            "Delete this tutor and all related session requests?"
        );

        if (!confirmed) {
            event.preventDefault();
        }
    });
});