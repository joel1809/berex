/* ==========================================================================
   Berex: application scripts (loaded after Bootstrap on every page)
   1. Confirmation modal for sensitive actions   <form data-confirm="...">
   2. Order builder: product lines and live totals
   3. Order form: requesters (contacts) of the selected customer
   4. Arrival builder: lots received with a new arrival
   5. Charges entered with a new arrival
   6. A form is only sent once, even on a double click
   7. Edit window opened again when its form was refused   <div class="modal" data-show-on-load>
   8. Small page actions   data-history-back, data-submit-on-change   (data-print is handled by main.js)
   ========================================================================== */
(function () {
  "use strict";

  function formatMoney(amount, currency, decimals) {
    var value = Number(amount || 0).toLocaleString("fr-FR", {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals
    });
    return value.replace(/ | /g, " ") + " " + currency;
  }

  document.addEventListener("DOMContentLoaded", function () {

    /* 1. Confirmation modal ------------------------------------------------ */
    var modalEl = document.getElementById("confirmModal");
    var pendingForm = null;

    if (modalEl && window.bootstrap) {
      var modal = new bootstrap.Modal(modalEl);

      document.addEventListener("submit", function (e) {
        var form = e.target.closest("form[data-confirm]");
        if (!form || form.dataset.confirmed === "1") return;

        e.preventDefault();
        pendingForm = form;
        document.getElementById("confirmMessage").textContent = form.dataset.confirm;
        var accept = document.getElementById("confirmAccept");
        accept.className = "btn " + (form.dataset.confirmClass || "btn-primary");
        accept.textContent = form.dataset.confirmLabel || "Confirmer";
        modal.show();
      }, true);

      document.getElementById("confirmAccept").addEventListener("click", function () {
        if (!pendingForm) return;
        var form = pendingForm;
        pendingForm = null;
        form.dataset.confirmed = "1";
        form.dataset.sent = "1"; // form.submit() below fires no submit event: a new click must not send it again
        modal.hide();
        form.submit();
      });
    }

    /* 2. Order builder ------------------------------------------------------ */
    document.querySelectorAll("[data-order-builder]").forEach(function (builder) {
      var body = builder.querySelector("[data-lines]");
      var template = builder.querySelector("template[data-line-template]");
      var currency = builder.dataset.currency || "";
      var decimals = Number(builder.dataset.decimals || 0);
      var nextIndex = body.querySelectorAll("tr").length;

      /* Only offer the arrivals that still hold the chosen product; return the chosen arrival's stock. */
      function syncArrival(row, productId) {
        var arrivalSelect = row.querySelector("[data-arrival]");
        if (!arrivalSelect) return null;
        Array.from(arrivalSelect.options).forEach(function (option) {
          if (!option.value) return;
          var stock = JSON.parse(option.dataset.stock || "{}");
          var visible = !!productId && stock[productId] !== undefined;
          option.hidden = !visible;
          option.disabled = !visible;
          option.textContent = option.textContent.replace(/ \(\d+ dispo\.\)$/, "") + (stock[productId] !== undefined ? " (" + stock[productId] + " dispo.)" : "");
        });
        var chosen = arrivalSelect.options[arrivalSelect.selectedIndex];
        if (chosen && chosen.disabled) { arrivalSelect.value = ""; chosen = arrivalSelect.options[0]; }
        if (!chosen || !chosen.value) return null;
        var chosenStock = JSON.parse(chosen.dataset.stock || "{}");
        return chosenStock[productId] !== undefined ? Number(chosenStock[productId]) : 0;
      }

      function refreshLine(row) {
        var select = row.querySelector("[data-product]");
        var qtyInput = row.querySelector("[data-qty]");
        var option = select.options[select.selectedIndex];
        var price = option && option.dataset.price ? Number(option.dataset.price) : 0;
        var stock = option && option.dataset.stock !== undefined ? Number(option.dataset.stock) : null;
        var arrivalStock = syncArrival(row, option ? option.value : "");
        if (arrivalStock !== null) stock = arrivalStock;
        var qty = Number(qtyInput.value || 0);
        var hint = row.querySelector("[data-stock-hint]");

        row.querySelector("[data-line-price]").textContent = option && option.value ? "× " + formatMoney(price, currency, decimals) : "";
        row.querySelector("[data-line-total]").textContent = formatMoney(price * qty, currency, decimals);
        row.dataset.total = String(price * qty);

        if (hint) {
          if (!option || !option.value) {
            hint.textContent = "";
          } else if (stock !== null && qty > stock) {
            hint.className = "small text-warning-emphasis line-hint";
            var icon = document.createElement("i");
            icon.className = "bi bi-exclamation-triangle me-1";
            var unit = stock > 1 ? (option.dataset.unitPlural || option.dataset.unit || "") : (option.dataset.unit || "");
            var message = stock > 0
              ? "Seulement " + stock + " " + unit + " en stock : " + (qty - stock) + " avec délai"
              : "Rupture de stock : livraison avec délai";
            hint.replaceChildren(icon, document.createTextNode(message));
          } else {
            hint.className = "small text-secondary line-hint";
            hint.textContent = (option.dataset.unit ? "Unité : " + option.dataset.unit : "");
          }
        }
      }

      function refreshTotals() {
        var total = 0;
        var count = 0;
        body.querySelectorAll("tr").forEach(function (row) {
          total += Number(row.dataset.total || 0);
          if (row.querySelector("[data-product]").value) count++;
        });
        builder.querySelectorAll("[data-order-total]").forEach(function (el) { el.textContent = formatMoney(total, currency, decimals); });
        builder.querySelectorAll("[data-order-count]").forEach(function (el) { el.textContent = count; });
        var empty = builder.querySelector("[data-lines-empty]");
        if (empty) empty.classList.toggle("d-none", body.querySelectorAll("tr").length > 0);
      }

      function addLine(productId) {
        var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
        body.insertAdjacentHTML("beforeend", html);
        var row = body.lastElementChild;
        if (productId) row.querySelector("[data-product]").value = productId;
        refreshLine(row);
        refreshTotals();
        return row;
      }

      body.addEventListener("change", function (e) {
        var row = e.target.closest("tr");
        if (row) { refreshLine(row); refreshTotals(); }
      });
      body.addEventListener("input", function (e) {
        var row = e.target.closest("tr");
        if (row && e.target.matches("[data-qty]")) { refreshLine(row); refreshTotals(); }
      });
      body.addEventListener("click", function (e) {
        var btn = e.target.closest("[data-remove-line]");
        if (!btn) return;
        btn.closest("tr").remove();
        refreshTotals();
      });

      builder.querySelectorAll("[data-add-line]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          addLine().querySelector("[data-product]").focus();
        });
      });

      body.querySelectorAll("tr").forEach(refreshLine);
      if (!body.querySelectorAll("tr").length) addLine(builder.dataset.preselect || null);
      refreshTotals();
    });

    /* 3. Requesters of the chosen customer ------------------------- */
    var customerSelect = document.querySelector("[data-customer-select]");
    var buyerSelect = document.querySelector("[data-buyer-select]");
    var addressInput = document.querySelector("[data-delivery-address]");

    if (customerSelect && buyerSelect) {
      var syncBuyers = function (keepValue) {
        var customerId = customerSelect.value;
        Array.from(buyerSelect.options).forEach(function (option) {
          if (!option.value) return;
          var visible = option.dataset.customer === customerId;
          option.hidden = !visible;
          option.disabled = !visible;
        });
        var current = buyerSelect.options[buyerSelect.selectedIndex];
        if (!keepValue || (current && current.disabled)) buyerSelect.value = "";

        var chosen = customerSelect.options[customerSelect.selectedIndex];
        if (addressInput && !keepValue && chosen) addressInput.value = chosen.dataset.address || "";
      };
      customerSelect.addEventListener("change", function () { syncBuyers(false); });
      syncBuyers(true);
    }

    /* 4. Arrival builder: lots received with a new arrival ------------------ */
    document.querySelectorAll("[data-arrival-builder]").forEach(function (builder) {
      var body = builder.querySelector("[data-lines]");
      var template = builder.querySelector("template[data-line-template]");
      var currency = builder.dataset.currency || "";
      var decimals = Number(builder.dataset.decimals || 0);
      var nextIndex = Number(body.dataset.nextIndex || 0);

      function refreshLine(row) {
        var select = row.querySelector("[data-product]");
        var option = select.options[select.selectedIndex];
        var qty = Number(row.querySelector("[data-qty]").value || 0);
        var costValue = row.querySelector("[data-cost]").value;
        var total = qty * Number(costValue || 0);

        row.querySelector("[data-unit-hint]").textContent = option && option.value && option.dataset.unit ? "Unité : " + option.dataset.unit : "";
        row.querySelector("[data-line-total]").textContent = costValue === "" ? "—" : formatMoney(total, currency, decimals);
        row.dataset.total = String(total);
      }

      function refreshTotals() {
        var total = 0;
        body.querySelectorAll("tr").forEach(function (row) { total += Number(row.dataset.total || 0); });
        builder.querySelectorAll("[data-arrival-total]").forEach(function (el) { el.textContent = formatMoney(total, currency, decimals); });
        var empty = builder.querySelector("[data-lines-empty]");
        if (empty) empty.classList.toggle("d-none", body.querySelectorAll("tr").length > 0);
      }

      function addLine() {
        body.insertAdjacentHTML("beforeend", template.innerHTML.replace(/__INDEX__/g, String(nextIndex++)));
        var row = body.lastElementChild;
        refreshLine(row);
        refreshTotals();
        return row;
      }

      body.addEventListener("input", function (e) {
        var row = e.target.closest("tr");
        if (row) { refreshLine(row); refreshTotals(); }
      });
      body.addEventListener("change", function (e) {
        var row = e.target.closest("tr");
        if (row) { refreshLine(row); refreshTotals(); }
      });
      body.addEventListener("click", function (e) {
        var btn = e.target.closest("[data-remove-line]");
        if (!btn) return;
        btn.closest("tr").remove();
        refreshTotals();
      });

      builder.querySelectorAll("[data-add-line]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          addLine().querySelector("[data-product]").focus();
        });
      });

      body.querySelectorAll("tr").forEach(refreshLine);
      if (!body.querySelectorAll("tr").length) addLine();
      refreshTotals();
    });

    /* 5. Charges entered with a new arrival --------------------------------- */
    document.querySelectorAll("[data-charge-lines]").forEach(function (body) {
      var builder = body.closest("[data-arrival-builder]");
      var template = builder.querySelector("template[data-charge-template]");
      var currency = builder.dataset.currency || "";
      var decimals = Number(builder.dataset.decimals || 0);
      var nextIndex = Number(body.dataset.nextIndex || 0);

      function refreshCharges() {
        var total = 0;
        body.querySelectorAll("[data-charge-amount]").forEach(function (input) { total += Number(input.value || 0); });
        builder.querySelector("[data-charges-total]").textContent = formatMoney(total, currency, decimals);
        var hasCharges = body.querySelectorAll("tr").length > 0;
        builder.querySelector("[data-charges-table]").classList.toggle("d-none", !hasCharges);
        builder.querySelector("[data-charges-empty]").classList.toggle("d-none", hasCharges);
      }

      body.addEventListener("input", refreshCharges);
      body.addEventListener("click", function (e) {
        var btn = e.target.closest("[data-remove-charge]");
        if (!btn) return;
        btn.closest("tr").remove();
        refreshCharges();
      });
      builder.querySelector("[data-add-charge]").addEventListener("click", function () {
        body.insertAdjacentHTML("beforeend", template.innerHTML.replace(/__INDEX__/g, String(nextIndex++)));
        refreshCharges();
        body.lastElementChild.querySelector("[data-charge-type]").focus();
      });

      refreshCharges();
    });

    /* 6. Single submission: a second click must not record a sale or an expense twice ---- */
    document.addEventListener("submit", function (e) {
      var form = e.target;
      if (e.defaultPrevented || (form.getAttribute("method") || "get").toLowerCase() !== "post") return;
      if (form.dataset.sent === "1") { e.preventDefault(); return; }
      form.dataset.sent = "1";
    });

    /* Coming back with the browser's Back button shows the page as it was left: allow sending again. */
    window.addEventListener("pageshow", function (e) {
      if (!e.persisted) return;
      document.querySelectorAll("form[data-sent], form[data-confirmed]").forEach(function (form) {
        delete form.dataset.sent;
        delete form.dataset.confirmed;
      });
    });

    /* 7. Edit window whose form was refused: open it again on what was typed ---- */
    document.querySelectorAll(".modal[data-show-on-load]").forEach(function (editModal) {
      if (window.bootstrap) bootstrap.Modal.getOrCreateInstance(editModal).show();
    });

    /* 8. Small page actions: no inline handlers, which the security policy of the pages refuses ---- */
    document.addEventListener("click", function (e) {
      if (e.target.closest("[data-history-back]")) window.history.back();
    });
    document.addEventListener("change", function (e) {
      if (e.target.matches("[data-submit-on-change]")) e.target.form.submit();
    });
  });
})();
