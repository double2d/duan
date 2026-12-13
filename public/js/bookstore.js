/* Shared interaction layer for the Blade storefront and administration. */
(() => {
    const root = document.documentElement;
    const readPreference = (key) => {
        try {
            return localStorage.getItem(key);
        } catch {
            return null;
        }
    };
    const savePreference = (key, value) => {
        try {
            localStorage.setItem(key, value);
        } catch {
            /* Private browsing can disable storage. */
        }
    };
    const setTheme = (theme) => {
        root.dataset.theme = theme;
        root.dataset.bsTheme = theme;
        document.querySelectorAll("[data-theme-toggle]").forEach((button) => {
            const isDark = theme === "dark";
            button.setAttribute("aria-pressed", String(isDark));
            button.setAttribute(
                "aria-label",
                isDark ? "Chuyển sang chế độ sáng" : "Chuyển sang chế độ tối",
            );
            button.querySelector("i").className = isDark
                ? "bi bi-moon"
                : "bi bi-sun";
        });
        document.dispatchEvent(
            new CustomEvent("bookstore:theme", { detail: { theme } }),
        );
    };
    setTheme(readPreference("bookstore-theme") === "dark" ? "dark" : "light");
    root.dataset.rail =
        readPreference("bookstore-rail") === "compact" ? "compact" : "full";

    document.addEventListener("DOMContentLoaded", () => {
        setTheme(root.dataset.theme);
        document.querySelectorAll("[data-theme-toggle]").forEach((button) =>
            button.addEventListener("click", () => {
                const next = root.dataset.theme === "dark" ? "light" : "dark";
                setTheme(next);
                savePreference("bookstore-theme", next);
            }),
        );
        const sidebar = document.getElementById("app-sidebar");
        const backdrop = document.querySelector(".sidebar-backdrop");
        let menuOpener = null;
        let backdropTimer;
        const setMenu = (open) => {
            clearTimeout(backdropTimer);
            const opacity = getComputedStyle(backdrop).opacity;
            root.classList.toggle("menu-open", open);
            backdrop.hidden = false;
            backdrop.inert = !open;
            if (!open) {
                backdropTimer = setTimeout(() => {
                    backdrop.hidden = true;
                }, matchMedia("(prefers-reduced-motion: reduce)").matches ? 0 : 200);
            }
            document.dispatchEvent(new CustomEvent("bookstore:menu", { detail: { open, opacity } }));
            document
                .querySelectorAll("[data-menu-toggle]")
                .forEach((button) =>
                    button.setAttribute("aria-expanded", String(open)),
                );
            if (window.innerWidth < 992) sidebar.inert = !open;
            if (open) sidebar.querySelector("a")?.focus();
            else menuOpener?.focus();
        };
        document.querySelectorAll("[data-menu-toggle]").forEach((button) =>
            button.addEventListener("click", () => {
                menuOpener = button;
                setMenu(!root.classList.contains("menu-open"));
            }),
        );
        document
            .querySelector("[data-menu-close]")
            .addEventListener("click", () => setMenu(false));
        const syncViewport = () => {
            sidebar.inert =
                window.innerWidth < 992 &&
                !root.classList.contains("menu-open");
            if (window.innerWidth >= 992) {
                clearTimeout(backdropTimer);
                root.classList.remove("menu-open");
                backdrop.hidden = true;
                document
                    .querySelectorAll("[data-menu-toggle]")
                    .forEach((button) =>
                        button.setAttribute("aria-expanded", "false"),
                    );
            }
        };
        syncViewport();
        window.addEventListener("resize", syncViewport);
        const catalogFilters = document.querySelector(".catalog-filter-panel");
        if (catalogFilters) {
            const desktopFilters = window.matchMedia("(min-width: 992px)");
            catalogFilters.open = desktopFilters.matches;
            desktopFilters.addEventListener("change", (event) => {
                catalogFilters.open = event.matches;
            });
        }
        const fold = document.querySelector("[data-sidebar-fold]");
        const syncFold = () => {
            const expanded = root.dataset.rail !== "compact";
            fold.setAttribute("aria-expanded", String(expanded));
            fold.setAttribute(
                "aria-label",
                expanded ? "Thu gọn thanh bên" : "Mở rộng thanh bên",
            );
            fold.title = fold.getAttribute("aria-label");
        };
        syncFold();
        fold.addEventListener("click", () => {
            root.dataset.rail =
                root.dataset.rail === "compact" ? "full" : "compact";
            savePreference("bookstore-rail", root.dataset.rail);
            syncFold();
        });

        const search = document.getElementById("nav-search-input");
        const suggestions = document.getElementById("nav-search-suggest");
        const searchForm = document.querySelector("[data-suggest-url]");
        let timer;
        let request;
        const closeSuggestions = () => {
            if (!suggestions) return;
            suggestions.hidden = true;
            search.setAttribute("aria-expanded", "false");
        };
        if (search) {
            search.addEventListener("input", () => {
                clearTimeout(timer);
                request?.abort();
                const query = search.value.trim();
                closeSuggestions();
                if (query.length < 2) return;
                timer = setTimeout(async () => {
                    request = new AbortController();
                    try {
                        const url = new URL(
                            searchForm.dataset.suggestUrl,
                            window.location.origin,
                        );
                        url.searchParams.set("q", query);
                        const response = await fetch(url, {
                            signal: request.signal,
                            headers: { Accept: "application/json" },
                        });
                        if (!response.ok) return;
                        const items = await response.json();
                        if (
                            !Array.isArray(items) ||
                            search.value.trim() !== query
                        )
                            return;
                        suggestions.replaceChildren();
                        items.forEach((item) => {
                            const destination = new URL(
                                item.url,
                                window.location.origin,
                            );
                            if (destination.origin !== window.location.origin)
                                return;
                            const link = document.createElement("a");
                            link.href = destination.href;
                            const text = document.createElement("span");
                            const title = document.createElement("strong");
                            title.textContent = item.title;
                            const author = document.createElement("small");
                            author.textContent = item.author;
                            text.append(title, author);
                            const price = document.createElement("span");
                            price.className = "suggestion-price";
                            price.textContent = item.price;
                            link.append(text, price);
                            suggestions.append(link);
                        });
                        suggestions.hidden = !suggestions.childElementCount;
                        if (!suggestions.hidden) {
                            document.dispatchEvent(new CustomEvent("bookstore:suggestions"));
                        }
                        search.setAttribute(
                            "aria-expanded",
                            String(!suggestions.hidden),
                        );
                    } catch {
                        closeSuggestions();
                    }
                }, 220);
            });
            search.addEventListener("keydown", (event) => {
                if (event.key === "ArrowDown" && !suggestions.hidden) {
                    event.preventDefault();
                    suggestions.querySelector("a")?.focus();
                }
            });
            suggestions.addEventListener("keydown", (event) => {
                const links = [...suggestions.querySelectorAll("a")];
                const index = links.indexOf(document.activeElement);
                if (event.key === "ArrowDown") {
                    event.preventDefault();
                    links[(index + 1) % links.length]?.focus();
                }
                if (event.key === "ArrowUp") {
                    event.preventDefault();
                    index <= 0 ? search.focus() : links[index - 1]?.focus();
                }
            });
            document.addEventListener("click", (event) => {
                if (!searchForm.contains(event.target)) closeSuggestions();
            });
            document.addEventListener("focusin", (event) => {
                if (!searchForm.contains(event.target)) closeSuggestions();
            });
        }
        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape") {
                if (root.classList.contains("menu-open")) setMenu(false);
                if (suggestions && !suggestions.hidden) {
                    closeSuggestions();
                    search.focus();
                }
            }
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === "k" &&
                search
            ) {
                event.preventDefault();
                search.focus();
            }
            if (event.key === "Tab" && root.classList.contains("menu-open")) {
                const links = [...sidebar.querySelectorAll("a, button")].filter(
                    (element) =>
                        element.getClientRects().length && !element.disabled,
                );
                const first = links[0];
                const last = links.at(-1);
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last?.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first?.focus();
                }
            }
        });
        document.querySelectorAll("img[data-book-cover]").forEach((img) => {
            const showFallback = () => {
                img.hidden = true;
                const fallback = img.nextElementSibling;
                if (fallback) fallback.hidden = false;
            };
            img.addEventListener("error", showFallback);
            if (img.complete && !img.naturalWidth) showFallback();
        });
    });
})();
