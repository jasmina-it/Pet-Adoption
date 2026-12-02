document.addEventListener("DOMContentLoaded", () => {
    // Mobile navigation menu.
    // Search, filters and form validation run on the server in PHP.
    document.querySelectorAll(".menu-toggle").forEach((toggle) => {
        const nav = toggle.parentElement.querySelector(".nav-links");
        if (!nav) return;
        const setOpen = (open) => {
            nav.classList.toggle("open", open);
            toggle.setAttribute("aria-expanded", String(open));
            toggle.setAttribute("aria-label", open ? "Мәзірді жабу" : "Мәзірді ашу");
        };
        toggle.addEventListener("click", () => setOpen(!nav.classList.contains("open")));
        nav.querySelectorAll("a").forEach((link) => link.addEventListener("click", () => setOpen(false)));
        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape") setOpen(false);
        });
    });

    // Ask for confirmation before submitting forms marked with data-confirm (delete buttons).
    document.querySelectorAll("form[data-confirm]").forEach((form) => {
        form.addEventListener("submit", (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    // Flash messages disappear after a few seconds (errors stay a bit longer).
    document.querySelectorAll(".flash").forEach((flash) => {
        const delay = flash.classList.contains("flash-error") ? 8000 : 5000;
        setTimeout(() => {
            flash.classList.add("hide");
            setTimeout(() => flash.remove(), 450);
        }, delay);
    });

    // Request status select saves itself on change.
    document.querySelectorAll("select[data-autosubmit]").forEach((select) => {
        select.addEventListener("change", () => select.form.submit());
    });

    // Live image preview in the animal form.
    const urlInput = document.getElementById("image_url");
    const preview = document.getElementById("image-preview");
    if (urlInput && preview) {
        const update = () => {
            const value = urlInput.value.trim();
            if (/^https?:\/\//i.test(value)) {
                preview.dataset.fallback = "";
                preview.src = value;
                preview.hidden = false;
            } else {
                preview.hidden = true;
            }
        };
        urlInput.addEventListener("input", update);
    }
});

// Broken photo links get a neutral placeholder instead of an empty frame.
// "error" does not bubble, so it is caught in the capture phase.
document.addEventListener("error", (event) => {
    const img = event.target;
    if (!(img instanceof HTMLImageElement) || img.dataset.fallback) return;
    img.dataset.fallback = "1";
    img.src = "data:image/svg+xml;utf8," + encodeURIComponent(
        "<svg xmlns='http://www.w3.org/2000/svg' width='600' height='420' viewBox='0 0 600 420'>" +
        "<rect width='600' height='420' fill='#eaf4ed'/>" +
        "<text x='300' y='235' font-size='120' text-anchor='middle'>🐾</text></svg>"
    );
}, true);
