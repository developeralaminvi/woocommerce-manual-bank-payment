jQuery(function ($) {
  // Wait for the checkout page to be ready
  $(document.body).on(
    "change",
    "#manual_bank_payment_screenshot_file",
    function () {
      var $file_input = $(this);
      var $status_span = $("#mbp-upload-status");
      var $hidden_input = $("#manual_bank_payment_screenshot_id");

      if ($file_input[0].files.length === 0) {
        return;
      }

      var file_data = $file_input[0].files[0];
      var form_data = new FormData();

      form_data.append("file", file_data);
      form_data.append("action", "mbp_upload_screenshot");
      form_data.append("nonce", mbp_ajax.nonce);

      // Show uploading message and disable checkout button
      $status_span.text(mbp_ajax.uploading_text).css("color", "orange").show();
      $(".woocommerce-checkout-payment .button").prop("disabled", true);
      $hidden_input.val("");

      $.ajax({
        url: mbp_ajax.ajax_url,
        type: "POST",
        data: form_data,
        contentType: false,
        processData: false,
        success: function (response) {
          if (response.success) {
            // Update status and populate hidden field
            $status_span
              .text(
                $file_input.val().split("\\").pop() + " uploaded successfully."
              )
              .css("color", "green")
              .show();
            $hidden_input.val(response.data.attachment_id);
          } else {
            // Show error message
            var errorMessage =
              response.data && response.data.message
                ? response.data.message
                : mbp_ajax.error_text;
            $status_span
              .text("Error: " + errorMessage)
              .css("color", "red")
              .show();
            $file_input.val(""); // Clear the file input
          }
        },
        error: function () {
          $status_span.text(mbp_ajax.error_text).css("color", "red").show();
          $file_input.val(""); // Clear the file input
        },
        complete: function () {
          // Re-enable checkout button
          $(".woocommerce-checkout-payment .button").prop("disabled", false);
        },
      });
    }
  );
});
