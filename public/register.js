(() => {
    const form = document.querySelector("#registration");
    const initial = JSON.parse(
        document.querySelector("#registration-data").textContent,
    );
    let selected = initial.selected,
        existing = Boolean(selected || $("#lookup").val()),
        request,
        timer;
    const money = (value) => "Rp " + Number(value).toLocaleString("id-ID");
    const formatDate = (date) =>
        date ? date.split("-").reverse().join("/") : null;
    const patientInfo = (p) =>
        [
            "RM" + String(p.id).padStart(5, "0"),
            formatDate(p.birth),
            p.sex === "L" ? "Laki-laki" : "Perempuan",
        ].join(" · ");
    function toggle(selector, on) {
        $(selector).prop("hidden", !on).find(":input").prop("disabled", !on);
    }
    function mode(old) {
        existing = old;
        toggle("#new", !old);
        toggle("#return", old);
        $("[data-mode]").attr("aria-pressed", function () {
            return String((this.dataset.mode === "return") === old);
        });
        update();
    }
    function renderMatches(rows) {
        $("#matches").empty();
        for (const p of rows) {
            const row = $('<button type="button">').append(
                $("<strong>").text(p.name),
                $("<small>").text(patientInfo(p)),
            );
            row.on("click", () => pick(p));
            $("#matches").append(row);
        }
        $("#lookup-info").text(
            !$("#lookup").val()
                ? "Ketik nama atau nomor, lalu pilih pasien yang sesuai."
                : rows.length
                  ? rows.length +
                    " hasil. Cocokkan tanggal lahir dan nomor RM." +
                    (rows.length === 30
                        ? " Persempit pencarian untuk hasil lainnya."
                        : "")
                  : "Pasien tidak ditemukan. Periksa pencarian atau pilih Pasien baru.",
        );
    }
    function pick(p) {
        selected = p;
        $("#patient").val(p?.id || "");
        $("#picked").prop("hidden", !p);
        $("#matches,#lookup-info,.search:has(#lookup),label[for=lookup]").prop(
            "hidden",
            !!p,
        );
        if (p) {
            $("#picked strong").text(p.name);
            $("#picked small").text(patientInfo(p));
            $("#picked .avatar").text(p.name.charAt(0));
        }
        update();
    }
    $("#lookup").on("input", function () {
        clearTimeout(timer);
        request?.abort();
        const find = this.value.trim();
        $("#matches").empty();
        if (!find) {
            renderMatches([]);
            return;
        }
        $("#lookup-info").text("Mencari pasien…");
        timer = setTimeout(() => {
            request = $.ajax({
                url: "/daftar",
                data: { find },
                dataType: "json",
            })
                .done(renderMatches)
                .fail((xhr, status) => {
                    if (status !== "abort")
                        $("#lookup-info").text(
                            "Pencarian gagal. Periksa koneksi atau sesi Anda.",
                        );
                });
        }, 230);
    });
    $("#picked button").click(() => {
        pick(null);
        $("#lookup").trigger("focus").select();
    });
    $("[data-mode]").click(function () {
        mode(this.dataset.mode === "return");
        $(existing ? "#lookup" : "[name=name]").trigger("focus");
    });
    function filterTests() {
        const q = $("#test-query").val().trim().toLowerCase(),
            category = $("#category").val();
        let any = false;
        $(".category").each(function () {
            let found = false;
            $(this)
                .find(".choice")
                .each(function () {
                    const match = this.textContent.toLowerCase().includes(q);
                    this.hidden = !match;
                    if (match) found = true;
                });
            this.hidden =
                !found ||
                Boolean(category && category !== this.dataset.category);
            if (!this.hidden) any = true;
        });
        $("#nothing").prop("hidden", any);
        $("#test-list").scrollTop(0);
    }
    $("#category,#test-query").on("input change", filterTests);
    function update() {
        const mcu = $("[name=type]:checked").val() === "MCU";
        toggle("#general", !mcu);
        toggle("#mcu", mcu);
        const pkg = $("[name=package] option:selected"),
            items = $("#test-list :checked").get();
        const list = mcu
            ? pkg.data("tests") || []
            : items.map((i) => i.dataset.name);
        const newInfo = [
            formatDate($("[name=birth]").val()),
            $("[name=sex]").val()
                ? $("[name=sex] option:selected").text()
                : null,
        ].filter(Boolean);
        $("#who").text(
            existing
                ? selected?.name || "Pilih pasien"
                : $("[name=name]").val().trim() || "Pasien baru",
        );
        $("#who-info").text(
            existing
                ? selected
                    ? patientInfo(selected)
                    : "Pasien lama"
                : newInfo.join(" · ") || "Identitas belum lengkap",
        );
        $("#visit-type").text(mcu ? "MCU" : "Umum");
        $("#mcu-summary").empty();
        if (mcu) {
            for (const [key, label] of Object.entries({
                inst: "Instansi",
                doctor: "Pengirim",
                package: "Paket",
            })) {
                const sel = $("[name=" + key + "]");
                $("<dl>")
                    .append(
                        $("<dt>").text(label),
                        $("<dd>").text(
                            sel.val() ? sel.find(":selected").text() : "—",
                        ),
                    )
                    .appendTo("#mcu-summary");
            }
        }
        $("#summary").empty();
        list.forEach((name, index) => {
            const row = $("<li>").text(name);
            if (!mcu)
                $('<button type="button" class="icon">')
                    .text("×")
                    .attr({
                        title: "Hapus " + name,
                        "aria-label": "Hapus " + name,
                    })
                    .click(() => {
                        items[index].checked = false;
                        update();
                    })
                    .appendTo(row);
            row.appendTo("#summary");
        });
        if (!list.length)
            $("#summary").append(
                $('<li class="pending">').text(
                    mcu ? "Pilih paket MCU" : "Belum ada pemeriksaan dipilih",
                ),
            );
        $("#count").text(items.length + " dipilih");
        $("#total-tests").text(list.length + " parameter");
        const extras = [];
        if (mcu ? pkg.data("nurse") : $("[name=nurse]").is(":checked"))
            extras.push("Perawat");
        if ($("[name=pharmacy]").is(":checked")) extras.push("Farmasi");
        $("#extras").text(
            extras.length ? "Tambahan · " + extras.join(", ") : "",
        );
        $("#price").text(
            money(
                mcu
                    ? pkg.data("price") || 0
                    : items.reduce(
                          (sum, i) => sum + Number(i.dataset.price),
                          0,
                      ),
            ),
        );
        const invalidNik = !existing && !form.elements.nik.validity.valid;
        $("#nik-error").prop("hidden", !invalidNik);
        const missing = invalidNik
            ? "Periksa kembali NIK pasien."
            : existing && !selected
              ? "Pilih pasien lama terlebih dahulu."
              : form.querySelector("#new :invalid")
                ? "Lengkapi identitas pasien."
                : mcu && form.querySelector("#mcu :invalid")
                  ? "Lengkapi pilihan MCU."
                  : !list.length
                    ? "Pilih minimal satu pemeriksaan."
                    : "";
        $("#checklist").text(missing);
        $("#save-visit").prop("disabled", !!missing);
    }
    $(form).on("input change", "[name]", update);
    $(form).on("keydown", "input:not([type=checkbox])", function (event) {
        if (event.key === "Enter") {
            event.preventDefault();
            if (this.id === "lookup")
                $("#matches button:first").trigger("focus");
            if (this.id === "test-query")
                $("#test-list input:visible:first").trigger("focus");
        }
    });
    form.addEventListener("submit", (e) => {
        update();
        if ($("#save-visit").prop("disabled")) {
            e.preventDefault();
            e.stopPropagation();
        }
    });
    mode(existing);
    renderMatches(initial.matches);
    pick(selected);
    filterTests();
    window.addEventListener("pageshow", () => mode(existing));
})();
