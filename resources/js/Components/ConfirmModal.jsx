import Modal from './Modal';

/**
 * An in-app "Are you sure?" dialog, used instead of the browser's window.confirm().
 * It closes with Escape, the × button, a click on the backdrop, or "Cancel".
 * While `busy` is true both buttons are disabled so the action can't be sent twice.
 */
export default function ConfirmModal({
    open,
    onClose,
    onConfirm,
    title,
    message,
    confirmLabel = 'Confirm',
    busyLabel = 'Working…',
    busy = false,
}) {
    return (
        <Modal open={open} onClose={busy ? () => {} : onClose} title={title} size="max-w-md">
            <p data-test="confirm-message" className="text-muted-foreground">{message}</p>

            <div className="mt-8 flex justify-end gap-3">
                <button type="button" data-test="confirm-cancel" onClick={onClose} disabled={busy} className="btn btn-outlined btn-sm">
                    Cancel
                </button>

                <button type="button" data-test="confirm-accept" onClick={onConfirm} disabled={busy} className="btn btn-danger btn-sm">
                    {busy ? busyLabel : confirmLabel}
                </button>
            </div>
        </Modal>
    );
}
