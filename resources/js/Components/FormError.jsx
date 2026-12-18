export default function FormError({ message }) {
    return message ? <p className="text-sm text-danger">{message}</p> : null;
}
