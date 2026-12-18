import FormError from './FormError';

/** A label, an input and its error message. */
export default function TextField({ label, name, error, ...inputProps }) {
    return (
        <div className="space-y-2">
            <label htmlFor={name} className="label">{label}</label>
            <input id={name} name={name} className="input" {...inputProps} />
            <FormError message={error} />
        </div>
    );
}
