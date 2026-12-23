import React, { useEffect } from "react";

function money(value) {
  return Number(value || 0).toFixed(2);
}

function ReceiptModal({ receipt, cashierName, heading = "Print customer receipt?", onClose }) {
  useEffect(() => {
    if (!receipt) return undefined;

    const previousOverflow = document.body.style.overflow;
    const cancelOnEscape = (event) => {
      if (event.key === "Escape") onClose();
    };

    document.body.style.overflow = "hidden";
    window.addEventListener("keydown", cancelOnEscape);

    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener("keydown", cancelOnEscape);
    };
  }, [receipt, onClose]);

  if (!receipt) return null;

  function printReceipt() {
    window.print();
    onClose();
  }

  return (
    <div className="receipt-modal-backdrop" role="presentation">
      <section aria-labelledby="receipt-title" aria-modal="true" className="receipt-dialog" role="dialog">
        <div className="receipt-prompt receipt-actions">
          <div>
            <p className="eyebrow">Receipt #{receipt.id}</p>
            <h3 id="receipt-title">{heading}</h3>
            <p className="muted">This window stays open until you print or cancel.</p>
          </div>
          <button aria-label="Cancel receipt" className="receipt-close" onClick={onClose} type="button">
            &times;
          </button>
        </div>

        <article className="thermal-receipt">
          <header className="thermal-receipt-header">
            <h2>MAAZ MART</h2>
            <p>TAMALE-SAKASAKA</p>
            <p>Tel: 0242265616</p>
            <div className="receipt-rule" />
            <p><strong>SALES RECEIPT</strong></p>
          </header>

          <dl className="receipt-meta">
            <div><dt>Receipt</dt><dd>#{receipt.id}</dd></div>
            <div><dt>Date</dt><dd>{new Date(receipt.created_at).toLocaleString()}</dd></div>
            <div><dt>Cashier</dt><dd>{receipt.cashier?.name || cashierName || "Unknown"}</dd></div>
            <div><dt>Payment</dt><dd>{String(receipt.payment_method || "cash").replaceAll("_", " ")}</dd></div>
            {(receipt.customer_name || receipt.customer?.name) && (
              <div><dt>Customer</dt><dd>{receipt.customer_name || receipt.customer?.name}</dd></div>
            )}
          </dl>

          <div className="receipt-rule" />
          <div className="thermal-item-heading"><span>Item</span><span>Amount</span></div>
          <div className="thermal-items">
            {receipt.items?.map((item) => (
              <div className="thermal-item" key={item.id}>
                <strong>{item.product_name}</strong>
                <span className="thermal-item-calculation">{item.quantity} x {money(item.unit_price)}</span>
                <strong>{money(item.line_total)}</strong>
              </div>
            ))}
          </div>

          <div className="receipt-rule" />
          <div className="thermal-totals">
            <div><span>Subtotal</span><strong>GHS {money(receipt.subtotal)}</strong></div>
            {Number(receipt.discount_amount || 0) > 0 && (
              <div><span>Discount</span><strong>- GHS {money(receipt.discount_amount)}</strong></div>
            )}
            <div className="thermal-grand-total"><span>TOTAL</span><strong>GHS {money(receipt.total)}</strong></div>
            <div><span>Paid</span><strong>GHS {money(receipt.amount_paid)}</strong></div>
            {Number(receipt.credit_amount || 0) > 0 ? (
              <div><span>Balance due</span><strong>GHS {money(receipt.credit_amount)}</strong></div>
            ) : (
              <div><span>Change</span><strong>GHS {money(receipt.change_due)}</strong></div>
            )}
          </div>

          {receipt.notes && <p className="thermal-note"><strong>Note:</strong> {receipt.notes}</p>}
          <footer className="thermal-receipt-footer">
            <div className="receipt-rule" />
            <p>Thank you for shopping with us!</p>
            <p>Please keep this receipt.</p>
          </footer>
        </article>

        <div className="receipt-actions receipt-modal-buttons">
          <button className="ghost-button" onClick={onClose} type="button">Cancel</button>
          <button className="primary-button" onClick={printReceipt} type="button">Print receipt</button>
        </div>
      </section>
    </div>
  );
}

export default ReceiptModal;
