(function ($) {
  "use strict";

  let formFields = [];
  let fieldIdCounter = 0;

  // Initialise on document ready
  $(document).ready(function () {
    initFormBuilder();
    initFormList();
  });

  function initFormBuilder() {
    if ($(".fillable-forms-builder").length === 0) {
      return;
    }

    // Load existing form data
    const formDataElement = $("#form-data");
    if (formDataElement.length && formDataElement.val()) {
      try {
        formFields = JSON.parse(formDataElement.val());
        renderFields();
      } catch (e) {
        console.error("Error parsing form data:", e);
      }
    }

    // Field type buttons
    $(".field-type-btn").on("click", function () {
      const type = $(this).data("type");
      addField(type);
    });

    // Add field button
    $("#add-field-btn").on("click", function () {
      // Show a simple prompt to choose field type
      addField("text");
    });

    // Save form button
    $("#save-form").on("click", saveForm);

    // Enable drag and drop for reordering
    initDragAndDrop();
  }

  function addField(type) {
    const field = {
      id: ++fieldIdCounter,
      type: type,
      label: "",
      options:
        type === "select" || type === "radio" || type === "checkbox"
          ? ["Option 1"]
          : [],
    };

    formFields.push(field);
    renderFields();

    // Focus on the new field's label input
    setTimeout(() => {
      $(`#field-label-${field.id}`).focus();
    }, 100);
  }

  function renderFields() {
    const container = $("#form-fields-container");
    container.empty();

    if (formFields.length === 0) {
      container.html(
        '<p style="color: #646970; text-align: center; padding: 40px 20px;">No fields yet. Click a field type to add your first field.</p>',
      );
      return;
    }

    formFields.forEach((field, index) => {
      const fieldHtml = createFieldHtml(field, index);
      container.append(fieldHtml);
    });

    // Attach event handlers
    attachFieldEventHandlers();
  }

  function createFieldHtml(field, index) {
    const hasOptions =
      field.type === "select" ||
      field.type === "radio" ||
      field.type === "checkbox";

    let optionsHtml = "";
    if (hasOptions) {
      optionsHtml =
        '<div class="form-field-group"><label>Options</label><div class="form-field-options">';
      field.options.forEach((option, optIndex) => {
        optionsHtml += `
                    <div class="form-field-option">
                        <input type="text" class="field-option-input" data-field-index="${index}" data-option-index="${optIndex}" value="${escapeHtml(option)}" placeholder="Option ${optIndex + 1}">
                        <button type="button" class="button button-small remove-option-btn" data-field-index="${index}" data-option-index="${optIndex}">Remove</button>
                    </div>
                `;
      });
      optionsHtml += `
                <button type="button" class="button button-small add-option-btn" data-field-index="${index}">+ Add Option</button>
                </div></div>
            `;
    }

    return `
            <div class="form-field-item" data-field-index="${index}" draggable="true">
                <div class="form-field-header">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span class="form-field-drag-handle" title="Drag to reorder">⋮⋮</span>
                        <span class="form-field-type-badge">${field.type}</span>
                    </div>
                    <div class="form-field-actions">
                        <button type="button" class="button button-small remove-field-btn" data-field-index="${index}">Remove</button>
                    </div>
                </div>
                <div class="form-field-config">
                    <div class="form-field-group">
                        <label for="field-label-${field.id}">Field Label</label>
                        <input type="text" id="field-label-${field.id}" class="field-label-input" data-field-index="${index}" value="${escapeHtml(field.label)}" placeholder="Enter field label...">
                    </div>
                    ${optionsHtml}
                </div>
            </div>
        `;
  }

  function attachFieldEventHandlers() {
    // Label input
    $(".field-label-input").on("input", function () {
      const index = $(this).data("field-index");
      formFields[index].label = $(this).val();
    });

    // Remove field
    $(".remove-field-btn").on("click", function () {
      const index = $(this).data("field-index");
      if (confirm("Are you sure you want to remove this field?")) {
        formFields.splice(index, 1);
        renderFields();
      }
    });

    // Option input
    $(".field-option-input").on("input", function () {
      const fieldIndex = $(this).data("field-index");
      const optionIndex = $(this).data("option-index");
      formFields[fieldIndex].options[optionIndex] = $(this).val();
    });

    // Add option
    $(".add-option-btn").on("click", function () {
      const index = $(this).data("field-index");
      formFields[index].options.push("");
      renderFields();
    });

    // Remove option
    $(".remove-option-btn").on("click", function () {
      const fieldIndex = $(this).data("field-index");
      const optionIndex = $(this).data("option-index");
      formFields[fieldIndex].options.splice(optionIndex, 1);
      renderFields();
    });
  }

  function initDragAndDrop() {
    const container = $("#form-fields-container");

    container.on("dragstart", ".form-field-item", function (e) {
      $(this).addClass("dragging");
      e.originalEvent.dataTransfer.effectAllowed = "move";
      e.originalEvent.dataTransfer.setData("text/html", this.innerHTML);
    });

    container.on("dragend", ".form-field-item", function () {
      $(this).removeClass("dragging");
    });

    container.on("dragover", function (e) {
      e.preventDefault();
      e.originalEvent.dataTransfer.dropEffect = "move";

      const draggingItem = $(".form-field-item.dragging");
      const afterElement = getDragAfterElement(
        container[0],
        e.originalEvent.clientY,
      );

      if (afterElement == null) {
        container.append(draggingItem);
      } else {
        container[0].insertBefore(draggingItem[0], afterElement);
      }
    });

    container.on("drop", function (e) {
      e.preventDefault();
      reorderFieldsFromDOM();
    });
  }

  function getDragAfterElement(container, y) {
    const draggableElements = [
      ...container.querySelectorAll(".form-field-item:not(.dragging)"),
    ];

    return draggableElements.reduce(
      (closest, child) => {
        const box = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;

        if (offset < 0 && offset > closest.offset) {
          return { offset: offset, element: child };
        } else {
          return closest;
        }
      },
      { offset: Number.NEGATIVE_INFINITY },
    ).element;
  }

  function reorderFieldsFromDOM() {
    const newOrder = [];
    $(".form-field-item").each(function () {
      const index = $(this).data("field-index");
      newOrder.push(formFields[index]);
    });
    formFields = newOrder;
    renderFields();
  }

  function saveForm() {
    const formId = $("#form-id").val();
    const formTitle = $("#form-title").val().trim();

    if (!formTitle) {
      alert("Please enter a form title.");
      $("#form-title").focus();
      return;
    }

    if (formFields.length === 0) {
      alert("Please add at least one field to the form.");
      return;
    }

    // Validate fields
    for (let i = 0; i < formFields.length; i++) {
      if (!formFields[i].label.trim()) {
        alert(`Please enter a label for field ${i + 1}.`);
        return;
      }

      const hasOptions =
        formFields[i].type === "select" ||
        formFields[i].type === "radio" ||
        formFields[i].type === "checkbox";
      if (hasOptions && formFields[i].options.length === 0) {
        alert(
          `Please add at least one option for field "${formFields[i].label}".`,
        );
        return;
      }
    }

    const $saveBtn = $("#save-form");
    $saveBtn.prop("disabled", true).text("Saving...");

    $.ajax({
      url: fillableFormsAdmin.ajax_url,
      type: "POST",
      data: {
        action: "save_fillable_form",
        nonce: fillableFormsAdmin.nonce,
        form_id: formId,
        form_title: formTitle,
        form_data: formFields,
      },
      success: function (response) {
        if (response.success) {
          alert("Form saved successfully!");
          window.location.href = "admin.php?page=fillable-forms";
        } else {
          alert("Error: " + response.data);
        }
      },
      error: function () {
        alert("An error occurred while saving the form.");
      },
      complete: function () {
        $saveBtn.prop("disabled", false).text("Save Form");
      },
    });
  }

  function initFormList() {
    $(".fillable-forms-delete").on("click", function () {
      const formId = $(this).data("form-id");
      const $row = $(this).closest("tr");

      if (
        !confirm(
          "Are you sure you want to delete this form? This action cannot be undone.",
        )
      ) {
        return;
      }

      $(this).prop("disabled", true).text("Deleting...");

      $.ajax({
        url: fillableFormsAdmin.ajax_url,
        type: "POST",
        data: {
          action: "delete_fillable_form",
          nonce: fillableFormsAdmin.nonce,
          form_id: formId,
        },
        success: function (response) {
          if (response.success) {
            $row.fadeOut(300, function () {
              $(this).remove();
            });
          } else {
            alert("Error: " + response.data);
          }
        },
        error: function () {
          alert("An error occurred while deleting the form.");
        },
      });
    });
  }

  function escapeHtml(text) {
    const map = {
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#039;",
    };
    return text.replace(/[&<>"']/g, (m) => map[m]);
  }
})(jQuery);
