(function ($) {
  "use strict";

  const forms = {};

  // Initialise on document ready
  $(document).ready(function () {
    initialiseForms();
  });

  function initialiseForms() {
    $(".fillable-form-container").each(function () {
      const $container = $(this);
      const formId = $container.data("form-id");
      const formTitle = $container.data("form-title");

      forms[formId] = {
        container: $container,
        form: $container.find(".fillable-form"),
        formId: formId,
        formTitle: formTitle,
        datepickers: [],
      };

      initDatePickers(formId);
      initFormActions(formId);
      loadFromLocalStorage(formId);
    });
  }

  function initDatePickers(formId) {
    const form = forms[formId];
    const $datepickers = form.container.find(".fillable-form-datepicker");

    if (typeof flatpickr === "undefined") {
      console.warn("Flatpickr not loaded");
      return;
    }

    $datepickers.each(function () {
      const fp = flatpickr(this, {
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "F j, Y",
        allowInput: true,
        disableMobile: false, // Use native picker on mobile if preferred
        locale: {
          firstDayOfWeek: 1,
        },
      });
      form.datepickers.push(fp);
    });
  }

  function initFormActions(formId) {
    const form = forms[formId];

    // Clear form
    form.container.find(`#clear-form-${formId}`).on("click", function () {
      if (
        confirm(
          "Are you sure you want to clear all fields? This action cannot be undone.",
        )
      ) {
        clearForm(formId);
      }
    });

    // Print form
    form.container.find(`#print-form-${formId}`).on("click", function () {
      window.print();
    });

    // Download PDF
    form.container.find(`#download-pdf-${formId}`).on("click", function () {
      generatePDF(formId);
    });

    // Email form
    form.container.find(`#email-form-${formId}`).on("click", function () {
      emailForm(formId);
    });

    // Form input changes trigger auto-save
    form.form.on("input change", function () {
      scheduleAutoSave(formId);
    });
  }

  function clearForm(formId) {
    const form = forms[formId];
    form.form[0].reset();

    // Clear datepickers
    form.datepickers.forEach((dp) => dp.clear());

    // Clear local storage
    localStorage.removeItem(`fillable_form_${formId}`);

    // Hide auto-save status
    form.container.find(".fillable-form-autosave-status").removeClass("show");

    showNotice(formId, "Form cleared successfully.", "success");
  }

  function scheduleAutoSave(formId) {
    const form = forms[formId];

    if (form.autoSaveTimeout) {
      clearTimeout(form.autoSaveTimeout);
    }

    form.autoSaveTimeout = setTimeout(() => {
      saveToLocalStorage(formId);
    }, 1000); // Auto-save after 1 second of inactivity
  }

  function saveToLocalStorage(formId) {
    const form = forms[formId];
    const formData = getFormData(formId);

    try {
      localStorage.setItem(`fillable_form_${formId}`, JSON.stringify(formData));

      // Show auto-save indicator
      const $status = form.container.find(".fillable-form-autosave-status");
      $status.addClass("show");

      setTimeout(() => {
        $status.removeClass("show");
      }, 2000);
    } catch (e) {
      console.error("Error saving to local storage:", e);
    }
  }

  function loadFromLocalStorage(formId) {
    const form = forms[formId];

    try {
      const savedData = localStorage.getItem(`fillable_form_${formId}`);

      if (savedData) {
        const formData = JSON.parse(savedData);
        setFormData(formId, formData);

        showNotice(formId, "Previously saved data has been restored.", "info");
      }
    } catch (e) {
      console.error("Error loading from local storage:", e);
    }
  }

  function getFormData(formId) {
    const form = forms[formId];
    const formData = {};

    form.form.find("input, textarea, select").each(function () {
      const $input = $(this);
      const name = $input.attr("name");
      const type = $input.attr("type");

      if (!name) return;

      if (type === "checkbox") {
        if (!formData[name]) {
          formData[name] = [];
        }
        if ($input.is(":checked")) {
          formData[name].push($input.val());
        }
      } else if (type === "radio") {
        if ($input.is(":checked")) {
          formData[name] = $input.val();
        }
      } else {
        formData[name] = $input.val();
      }
    });

    return formData;
  }

  function setFormData(formId, formData) {
    const form = forms[formId];

    Object.keys(formData).forEach((name) => {
      const value = formData[name];
      const $input = form.form.find(`[name="${name}"]`);

      if ($input.length === 0) return;

      const type = $input.attr("type");

      if (type === "checkbox") {
        $input.each(function () {
          const $checkbox = $(this);
          if (Array.isArray(value) && value.includes($checkbox.val())) {
            $checkbox.prop("checked", true);
          }
        });
      } else if (type === "radio") {
        $input.each(function () {
          const $radio = $(this);
          if ($radio.val() === value) {
            $radio.prop("checked", true);
          }
        });
      } else {
        $input.val(value);

        // Update datepicker if it's a date field
        if (
          $input.hasClass("fillable-form-datepicker") &&
          $input[0]._flatpickr
        ) {
          $input[0]._flatpickr.setDate(value);
        }
      }
    });
  }

  function generatePDF(formId) {
    const form = forms[formId];

    if (typeof jspdf === "undefined") {
      showNotice(
        formId,
        "PDF library not loaded. Please refresh the page.",
        "error",
      );
      return;
    }

    try {
      const { jsPDF } = jspdf;
      const doc = new jsPDF();
      const formData = getFormData(formId);

      // PDF settings
      const margin = 20;
      const pageWidth = doc.internal.pageSize.getWidth();
      const pageHeight = doc.internal.pageSize.getHeight();
      const maxWidth = pageWidth - margin * 2;
      let yPosition = margin;

      // Title
      doc.setFontSize(18);
      doc.setFont("helvetica", "bold");
      doc.text(form.formTitle, margin, yPosition);
      yPosition += 15;

      // Date
      doc.setFontSize(10);
      doc.setFont("helvetica", "normal");
      doc.text(
        `Completed: ${new Date().toLocaleDateString()}`,
        margin,
        yPosition,
      );
      yPosition += 15;

      // Form fields
      doc.setFontSize(12);

      form.form.find(".fillable-form-field").each(function () {
        const $field = $(this);
        const label = $field.find(".fillable-form-label").text().trim();
        const $inputs = $field.find("input, textarea, select");

        // Check if we need a new page
        if (yPosition > pageHeight - 30) {
          doc.addPage();
          yPosition = margin;
        }

        // Field label
        doc.setFont("helvetica", "bold");
        doc.text(label, margin, yPosition);
        yPosition += 7;

        // Field value
        doc.setFont("helvetica", "normal");
        let value = "";

        if ($inputs.length === 1) {
          const $input = $inputs.first();
          const name = $input.attr("name");
          value = formData[name] || "";
        } else {
          // Multiple inputs (radio or checkbox)
          const name = $inputs.first().attr("name");
          const fieldValue = formData[name];

          if (Array.isArray(fieldValue)) {
            value = fieldValue.join(", ");
          } else {
            value = fieldValue || "";
          }
        }

        // Handle long text
        const lines = doc.splitTextToSize(value || "(not filled)", maxWidth);
        lines.forEach((line) => {
          if (yPosition > pageHeight - 20) {
            doc.addPage();
            yPosition = margin;
          }
          doc.text(line, margin + 5, yPosition);
          yPosition += 6;
        });

        yPosition += 8; // Space between fields
      });

      // Footer
      const totalPages = doc.internal.getNumberOfPages();
      for (let i = 1; i <= totalPages; i++) {
        doc.setPage(i);
        doc.setFontSize(8);
        doc.setTextColor(128);
        doc.text(`Page ${i} of ${totalPages}`, pageWidth / 2, pageHeight - 10, {
          align: "center",
        });
      }

      // Save the PDF
      const fileName = `${form.formTitle.replace(/[^a-z0-9]/gi, "_")}_${Date.now()}.pdf`;
      doc.save(fileName);

      showNotice(formId, "PDF downloaded successfully!", "success");
    } catch (e) {
      console.error("Error generating PDF:", e);
      showNotice(formId, "Error generating PDF. Please try again.", "error");
    }
  }

  function emailForm(formId) {
    const form = forms[formId];
    const formData = getFormData(formId);
    let emailBody = `Form: ${form.formTitle}\nCompleted: ${new Date().toLocaleString()}\n\n`;

    form.form.find(".fillable-form-field").each(function () {
      const $field = $(this);
      const label = $field.find(".fillable-form-label").text().trim();
      const $inputs = $field.find("input, textarea, select");

      let value = "";

      if ($inputs.length === 1) {
        const $input = $inputs.first();
        const name = $input.attr("name");
        value = formData[name] || "";
      } else {
        const name = $inputs.first().attr("name");
        const fieldValue = formData[name];

        if (Array.isArray(fieldValue)) {
          value = fieldValue.join(", ");
        } else {
          value = fieldValue || "";
        }
      }

      emailBody += `${label}\n${value || "(not filled)"}\n\n`;
    });

    // Create mailto link
    const subject = encodeURIComponent(form.formTitle);
    const body = encodeURIComponent(emailBody);
    const mailtoLink = `mailto:?subject=${subject}&body=${body}`;

    // Open email client
    window.location.href = mailtoLink;

    showNotice(formId, "Opening your email client...", "info");
  }

  function showNotice(formId, message, type) {
    const form = forms[formId];
    const $notice = form.container.find(".fillable-form-notice");

    $notice
      .removeClass("success error info")
      .addClass(type)
      .text(message)
      .addClass("show");

    setTimeout(() => {
      $notice.removeClass("show");
    }, 5000);
  }
})(jQuery);
