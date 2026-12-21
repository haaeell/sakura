(() => {
    const open = new Set();
    function position(ts) {
        const box = ts.control.getBoundingClientRect();
        const height = window.visualViewport?.height || innerHeight;
        const below = height - box.bottom - 12,
            above = box.top - 12;
        const up = below < 220 && above > below;
        const width = Math.min(Math.max(box.width, 176), innerWidth - 16);
        Object.assign(ts.dropdown.style, {
            position: "fixed",
            width: width + "px",
            left:
                Math.max(8, Math.min(box.left, innerWidth - width - 8)) + "px",
            top: up ? "auto" : box.bottom + 5 + "px",
            bottom: up ? innerHeight - box.top + 5 + "px" : "auto",
        });
        ts.dropdown_content.style.maxHeight =
            Math.min(300, Math.max(72, up ? above : below)) + "px";
    }
    function enhance(el) {
        if (
            el.tomselect ||
            !el.isConnected ||
            (el.matches(".swal2-select") && !el.options.length)
        )
            return;
        const plugins = el.multiple
            ? ["remove_button"]
            : !el.required && el.querySelector('option[value=""]')
              ? ["clear_button"]
              : [];
        const placeholder =
            el.getAttribute("placeholder") ||
            el.querySelector('option[value=""]')?.textContent ||
            "Pilih opsi";
        const config = {
            plugins,
            placeholder,
            create: false,
            searchField: ["text"],
            maxOptions: null,
            dropdownParent: el.closest("dialog") || "body",
            render: {
                no_results: () =>
                    '<div class="no-results">Data tidak ditemukan</div>',
                loading: () => '<div class="loading">Memuat data…</div>',
            },
            onDropdownOpen() {
                open.add(this);
                position(this);
            },
            onDropdownClose() {
                open.delete(this);
            },
            onDestroy() {
                open.delete(this);
            },
        };
        if (el.dataset.url)
            config.load = async function (query, done) {
                try {
                    const url = new URL(el.dataset.url, location.href);
                    url.searchParams.set("q", query);
                    const res = await fetch(url, {
                        headers: { Accept: "application/json" },
                    });
                    if (!res.ok) throw Error();
                    done(await res.json());
                } catch {
                    done();
                    this.dropdown_content.textContent = "Gagal memuat data.";
                }
            };
        const ts = new TomSelect(el, config);
        ts.positionDropdown = () => position(ts);
        ts.control_input.setAttribute(
            "aria-label",
            el.getAttribute("aria-label") ||
                el.labels?.[0]?.firstChild?.textContent?.trim() ||
                placeholder,
        );
        ts.control.append(
            lucide.createElement(lucide.ChevronDown, {
                class: "select-arrow",
                width: 17,
                height: 17,
            }),
        );
        if (el.hasAttribute("readonly")) ts.setReadOnly(true);
        el.addEventListener("invalid", () =>
            ts.wrapper.classList.add("was-invalid"),
        );
        el.addEventListener("change", () => {
            if (el.validity.valid) ts.wrapper.classList.remove("was-invalid");
        });
    }
    function scan(node, action) {
        if (node.nodeType !== 1) return;
        if (node.matches("select")) action(node);
        node.querySelectorAll("select").forEach(action);
    }
    scan(document.body, enhance);
    new MutationObserver((records) => {
        for (const record of records) {
            if (record.type === "attributes") {
                const el = record.target,
                    ts = el.tomselect;
                if (!ts) continue;
                if (ts.isDisabled !== el.disabled) ts.setDisabled(el.disabled);
                if (ts.isReadOnly !== el.hasAttribute("readonly"))
                    ts.setReadOnly(el.hasAttribute("readonly"));
                continue;
            }
            record.removedNodes.forEach((node) =>
                scan(node, (el) => {
                    if (!el.isConnected) el.tomselect?.destroy();
                }),
            );
            record.addedNodes.forEach((node) => scan(node, enhance));
        }
    }).observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ["disabled", "readonly"],
    });
    for (const event of ["resize", "scroll"])
        window.addEventListener(event, () => open.forEach(position), true);
    window.visualViewport?.addEventListener("resize", () =>
        open.forEach(position),
    );
    $(document).on("click", "[data-clear-answer]", function () {
        $(this)
            .siblings("label")
            .find("input")
            .prop("checked", false)
            .trigger("change");
    });
    for (const picker of document.querySelectorAll(".test-picker")) {
        const choices = [...picker.querySelectorAll(".choice input")];
        const visible = choices.filter.bind(
            choices,
            (input) =>
                !input.closest(".choice").hidden &&
                !input.closest(".category").hidden,
        );
        function setState(box, items) {
            const checked = items.filter((i) => i.checked).length;
            box.checked = items.length > 0 && checked === items.length;
            box.indeterminate = checked > 0 && checked < items.length;
        }
        function sync() {
            const shown = visible(),
                selected = choices.filter((i) => i.checked);
            setState(picker.querySelector("#all-tests"), shown);
            for (const box of picker.querySelectorAll(".category-toggle"))
                setState(
                    box,
                    shown.filter((i) => box.closest(".category").contains(i)),
                );
            $("#count").text(selected.length + " dipilih");
            $("#test-cost").text(
                "Total harga satuan · Rp " +
                    selected
                        .reduce((s, i) => s + Number(i.dataset.price), 0)
                        .toLocaleString("id-ID"),
            );
            $("#test-names").text(
                selected.map((i) => i.dataset.name).join(", ") ||
                    "Belum ada pemeriksaan dipilih.",
            );
        }
        function filter() {
            const q = $("#test-query").val().toLowerCase().trim(),
                category = $("#category").val();
            for (const i of choices)
                i.closest(".choice").hidden = !i.dataset.name
                    .toLowerCase()
                    .includes(q);
            for (const group of picker.querySelectorAll(".category"))
                group.hidden =
                    Boolean(category && group.dataset.category !== category) ||
                    !group.querySelector(".choice:not([hidden])");
            $("#nothing").prop("hidden", visible().length > 0);
            $("#test-list").scrollTop(0);
            sync();
        }
        function apply(items, checked) {
            items.forEach((i) => (i.checked = checked));
            items[0]?.dispatchEvent(new Event("change", { bubbles: true }));
            sync();
        }
        $("#all-tests").on("change", function () {
            apply(visible(), this.checked);
        });
        $("#none-tests").on("click", () => apply(choices, false));
        $(".category-toggle").on("change", function () {
            apply(
                visible().filter((i) => this.closest(".category").contains(i)),
                this.checked,
            );
        });
        $("#category,#test-query").on("input change", filter);
        $(picker).on("change", ".choice input", sync);
        filter();
    }
})();
