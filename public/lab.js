const refMode = document.querySelector("#master-form [name=mode]");
if (refMode) {
    function displayFields(reset) {
        const numeric = refMode.value === "angka";
        const photo = refMode.value === "foto";
        $("#reference-editor").toggle(!photo);
        $("#range-hint").toggle(numeric);
        $("#references label").each(function () {
            const text = numeric ? this.dataset.numeric : this.dataset.text;
            $(this).toggle(!!text).find("span").text(text);
            const input = this.querySelector("input");
            input.disabled = photo || !text;
            input.inputMode = numeric ? "decimal" : "text";
            if (reset) input.value = "";
        });
    }
    displayFields(false);
    refMode.addEventListener("change", () => displayFields(true));
    $("#master-form").on("input change", () => {
        $("#verify-reference button").prop("disabled", true);
        $("#unsaved").removeAttr("hidden");
    });
    $("#test-search").on("input", function () {
        const query = this.value.trim().toLowerCase();
        $("#catalog tbody tr").each(function () {
            $(this).toggle(this.textContent.toLowerCase().includes(query));
        });
    });
}
$(document).on("input", "#results input[type=number]", function () {
    const flag = this.closest("label").querySelector(".lab-flag");
    if (!flag) return;
    const value = this.valueAsNumber;
    const { low, high } = flag.dataset;
    let code = "";
    if (Number.isFinite(value)) {
        code =
            low !== "" && value < Number(low)
                ? "L"
                : high !== "" && value > Number(high)
                  ? "H"
                  : "N";
    }
    flag.dataset.flag = code;
    flag.textContent =
        { L: "L · Rendah", N: "N · Normal", H: "H · Tinggi" }[code] || "";
});
