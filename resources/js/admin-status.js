function initAdminStatusBadges() {
    document.querySelectorAll(".admin-status-menu").forEach((menu) => {
        menu.addEventListener("toggle", () => {
            if (!menu.open) return;
            const panel = menu.querySelector(".admin-status-menu-panel");
            if (!panel) return;
            const trigger = menu.querySelector("summary").getBoundingClientRect();
            const panelWidth = Math.min(250, window.innerWidth - 24);
            const left = Math.max(12, Math.min(trigger.right - panelWidth, window.innerWidth - panelWidth - 12));
            const panelHeight = panel.offsetHeight;
            const top = trigger.bottom + panelHeight + 12 > window.innerHeight
                ? Math.max(12, trigger.top - panelHeight - 8)
                : trigger.bottom + 8;
            panel.style.left = `${left}px`;
            panel.style.top = `${top}px`;
            panel.style.width = `${panelWidth}px`;
        });
    });

    document.addEventListener("click", (event) => {
        document.querySelectorAll(".admin-status-menu[open]").forEach((menu) => {
            if (!menu.contains(event.target)) menu.open = false;
        });
    });

    document.querySelectorAll("[data-admin-status-form]").forEach((form) => {
        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            const submit = form.querySelector('button[type="submit"]');
            const confirmation = submit?.dataset.confirmStatus;
            const paymentConfirmation = submit?.dataset.confirmPayment;
            if (paymentConfirmation && !window.confirm(paymentConfirmation)) return;
            if (confirmation && !window.confirm(`Konfirmasi perubahan status menjadi "${confirmation}"?`)) return;
            if (submit) submit.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: "POST",
                    body: new FormData(form),
                    headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
                    credentials: "same-origin",
                });
                const result = await response.json();
                if (!response.ok) throw new Error(Object.values(result.errors || {})[0]?.[0] || result.message || "Status gagal diperbarui.");
                window.location.reload();
            } catch (error) {
                window.alert(error.message || "Status gagal diperbarui.");
                if (submit) submit.disabled = false;
            }
        });
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAdminStatusBadges);
} else {
    initAdminStatusBadges();
}
