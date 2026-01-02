(function ($) {
  "use strict";

  $(function () {
    const $selectAll = $("#string-replacer-select-all");
    const $checkboxes = $('input[name="string_replacer_selected[]"]');

    // Handle select-all toggle for selective mode.
    $selectAll.on("change", function () {
      const checked = $(this).is(":checked");
      $checkboxes.prop("checked", checked);
    });

    // Keep select-all in sync when individual checkboxes change.
    $checkboxes.on("change", function () {
      if (!$selectAll.length) {
        return;
      }
      const allChecked =
        $checkboxes.length &&
        $checkboxes.filter(":checked").length === $checkboxes.length;
      $selectAll.prop("checked", allChecked);
    });
  });
})(jQuery);
