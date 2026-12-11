import { useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';

/**
 * A password field with a Show/Hide button inside it. Each page passes its
 * own theme classes for the field and the button.
 */
export function PasswordInput({
    id,
    name = 'password',
    autoComplete = 'current-password',
    invalid = false,
    inputClassName,
    toggleClassName,
}: {
    id: string;
    name?: string;
    autoComplete?: string;
    invalid?: boolean;
    inputClassName: string;
    toggleClassName: string;
}) {
    const { t } = useTranslation();
    const [isPasswordVisible, setIsPasswordVisible] = useState(false);

    return (
        <div className="relative">
            <input
                id={id}
                name={name}
                type={isPasswordVisible ? 'text' : 'password'}
                autoComplete={autoComplete}
                required
                aria-invalid={invalid}
                className={`${inputClassName} pr-24`}
            />
            <button
                type="button"
                onClick={() => setIsPasswordVisible((isVisible) => !isVisible)}
                aria-label={
                    isPasswordVisible ? t('Hide password') : t('Show password')
                }
                className={toggleClassName}
            >
                {isPasswordVisible ? t('Hide') : t('Show')}
            </button>
        </div>
    );
}
