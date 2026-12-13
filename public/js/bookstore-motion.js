/* Motion references: motiondivision/motion, juliangarnier/anime,
 * formkit/auto-animate. Native implementation: no runtime/CDN dependency. */
(() => {
    const preference = matchMedia("(prefers-reduced-motion: reduce)");
    const ease = "cubic-bezier(0.16, 1, 0.3, 1)";
    const running = new Map();

    // One animation per element: rapid input replaces rather than queues motion.
    const play = (element, frames, duration = 240, delay = 0) => {
        if (!element?.animate || document.hidden) return;
        running.get(element)?.cancel();
        const animation = element.animate(
            preference.matches ? [{ opacity: 1 }, { opacity: 0.85, offset: 0.35 }, { opacity: 1 }] : frames,
            { duration: preference.matches ? 100 : duration, delay: preference.matches ? 0 : delay, easing: ease },
        );
        running.set(element, animation);
        const release = () => {
            if (running.get(element) === animation) running.delete(element);
        };
        animation.addEventListener("finish", release, { once: true });
        animation.addEventListener("cancel", release, { once: true });
    };
    const stop = () => {
        for (const animation of running.values()) animation.cancel();
        running.clear();
    };
    preference.addEventListener("change", stop);
    document.addEventListener("visibilitychange", () => { if (document.hidden) stop(); });
    window.addEventListener("beforeprint", stop);
    window.addEventListener("pagehide", stop);

    document.addEventListener("DOMContentLoaded", () => {
        // Books settle against their spine, only in the first visible shelf.
        // No hidden CSS start state: content survives script failures and printing.
        const covers = [...document.querySelectorAll(".book-card .book-cover-box > img")]
            .filter((cover) => {
                const rect = cover.getBoundingClientRect();
                return rect.top < innerHeight && rect.bottom > 0;
            }).slice(0, 6);
        const navigation = performance.getEntriesByType("navigation")[0];
        if (navigation?.type !== "back_forward" && !preference.matches) {
            covers.forEach((cover, index) => play(cover, [
                { transform: "perspective(800px) rotateY(-12deg) translateX(6px)", opacity: 0.65 },
                { transform: "perspective(800px) rotateY(0deg) translateX(0)", opacity: 1 },
            ], 420, Math.min(index * 32, 128)));
            const detail = document.querySelector(".book-detail-cover > img");
            if (detail) play(detail, [
                { clipPath: "inset(0 12% 0 0)", opacity: 0.8 },
                { clipPath: "inset(0 0 0 0)", opacity: 1 },
            ], 400);
        }

        document.addEventListener("bookstore:menu", ({ detail }) => {
            play(document.querySelector(".sidebar-backdrop"), [
                { opacity: detail.opacity }, { opacity: detail.open ? 1 : 0 },
            ], detail.open ? 300 : 180);
        });
        document.addEventListener("bookstore:suggestions", () => {
            play(document.getElementById("nav-search-suggest"), [
                { opacity: 0.6, transform: "translateY(-5px)" },
                { opacity: 1, transform: "translateY(0)" },
            ], 180);
        });
        document.addEventListener("bookstore:theme", () => {
            play(document.querySelector("[data-theme-toggle] i"), [
                { transform: "rotate(0) scale(1)" },
                { transform: "rotate(12deg) scale(0.92)", offset: 0.3 },
                { transform: "rotate(0) scale(1)" },
            ], 240);
        });
        document.querySelectorAll(".dropdown").forEach((dropdown) => {
            dropdown.addEventListener("shown.bs.dropdown", () => {
                // Bootstrap positions the menu with transform: use translate instead.
                play(dropdown.querySelector(".dropdown-menu"), [
                    { opacity: 0.65, translate: "0 -5px" }, { opacity: 1, translate: "0 0" },
                ], 180);
            });
        });
        document.addEventListener("shown.bs.tab", (event) => {
            const selector = event.target.getAttribute("data-bs-target");
            if (!selector?.startsWith("#")) return;
            play(document.getElementById(selector.slice(1)), [{ opacity: 0.65 }, { opacity: 1 }], 180);
        });
        document.querySelectorAll(".catalog-filter-panel").forEach((panel) => {
            panel.addEventListener("toggle", () => {
                if (panel.open) play(panel.querySelector("form"), [
                    { opacity: 0.7, transform: "translateY(-4px)" },
                    { opacity: 1, transform: "translateY(0)" },
                ], 200);
            });
        });

        // Confirm server-rendered success and actual asynchronous cart updates.
        document.querySelectorAll(".app-content > .alert").forEach((alert) => {
            play(alert, [{ opacity: 0.6, transform: "translateY(-6px)" }, { opacity: 1, transform: "translateY(0)" }], 240);
        });
        const feedback = (element) => play(element, [
            { transform: "scale(1)", color: "var(--pen)" },
            { transform: "scale(1.08)", color: "var(--pen)", offset: 0.35 },
            { transform: "scale(1)", color: "var(--ink)" },
        ], 280);
        document.querySelectorAll("[data-cart-count], #cart-total-amount, .js-item-subtotal").forEach((element) => {
            new MutationObserver(() => feedback(element)).observe(element, { childList: true, characterData: true, subtree: true });
        });
        document.addEventListener("bookstore:cart-updated", ({ detail }) => {
            const status = document.getElementById("motion-status");
            if (status) status.textContent = `Giỏ hàng có ${detail.quantity} cuốn. Tổng tiền ${detail.total}.`;
        });

        const toast = document.getElementById("cart-feedback");
        let cartOpener;
        const announce = (message, error = false) => {
            if (!toast) return;
            toast.querySelector("[data-cart-message]").textContent = message;
            toast.classList.toggle("has-error", error);
            toast.querySelector(":scope > i").className = error ? "bi bi-exclamation-circle" : "bi bi-bag-check";
            toast.hidden = false;
            document.getElementById("motion-status").textContent = message;
            play(toast, [{ opacity: 0.6, translate: "0 8px" }, { opacity: 1, translate: "0 0" }], 240);
        };
        document.querySelector("[data-cart-feedback-close]")?.addEventListener("click", () => {
            toast.hidden = true;
            cartOpener?.focus({ preventScroll: true });
        });
        // Queue across cards as guest carts share one session. Never auto-retry a
        // failed POST: the server may already have accepted it before disconnect.
        let cartQueue = Promise.resolve();
        document.querySelectorAll("form[data-cart-add]").forEach((form) => {
            form.addEventListener("submit", (event) => {
                if (!window.fetch || !toast) return;
                event.preventDefault();
                if (form.getAttribute("aria-busy") === "true") return;
                const button = form.querySelector("button[type=submit]");
                const icon = button.querySelector("i");
                const body = new FormData(form);
                form.setAttribute("aria-busy", "true");
                button.disabled = true;
                button.classList.add("is-submitting");
                cartQueue = cartQueue.catch(() => {}).then(async () => {
                    try {
                        const response = await fetch(form.action, {
                            method: "POST", body,
                            headers: { Accept: "application/json" },
                            signal: AbortSignal.timeout(15000),
                        });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !data.success) {
                            const message = response.status === 419
                                ? "Phiên làm việc đã hết hạn. Hãy tải lại trang rồi thử lại."
                                : response.status === 429
                                    ? "Bạn thao tác quá nhanh. Hãy chờ một chút rồi thử lại."
                                    : response.status === 422 ? data.message : null;
                            throw new Error(message || "Không thể cập nhật. Hãy tải lại trang giỏ hàng để kiểm tra.");
                        }
                        document.querySelectorAll("[data-cart-count]").forEach((counter) => {
                            counter.textContent = data.total_quantity;
                            counter.hidden = !data.total_quantity;
                        });
                        document.querySelectorAll("[data-cart-mobile-label]").forEach((label) => { label.textContent = `Giỏ hàng (${data.total_quantity})`; });
                        icon.className = "bi bi-check2";
                        cartOpener = button;
                        announce(data.message);
                        play(icon, [{ transform: "scale(0.7)" }, { transform: "scale(1)" }], 180);
                        setTimeout(() => { icon.className = "bi bi-bag-plus"; }, 1600);
                    } catch (error) {
                        cartOpener = button;
                        announce(error.name === "TimeoutError" || error instanceof TypeError
                            ? "Kết nối bị gián đoạn. Hãy kiểm tra giỏ hàng trước khi thêm lại."
                            : error.message, true);
                    } finally {
                        form.removeAttribute("aria-busy");
                        button.disabled = false;
                        button.classList.remove("is-submitting");
                    }
                });
            });
        });

        // Normal form navigation stays native, including validation, files and buy_now.
        document.addEventListener("submit", (event) => {
            const form = event.target;
            if (event.defaultPrevented || form.target === "_blank" || form.matches(".cart-qty-form")) return;
            form.setAttribute("aria-busy", "true");
            event.submitter?.classList.add("is-submitting");
            setTimeout(() => {
                form.removeAttribute("aria-busy");
                event.submitter?.classList.remove("is-submitting");
            }, 12000);
        });
        window.addEventListener("pageshow", () => {
            document.querySelectorAll("form[aria-busy]").forEach((form) => form.removeAttribute("aria-busy"));
            document.querySelectorAll(".is-submitting").forEach((button) => button.classList.remove("is-submitting"));
        });
    });
})();
