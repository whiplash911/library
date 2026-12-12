import { useId, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { cn } from '@/lib/utils';
import type { BookCredit } from '@/types';

export type ComboboxOption = {
    id: number;
    name: string;
    /** What staff see; defaults to the name. */
    label?: string;
    /** A second, smaller line under the label. */
    description?: string;
};

type AdminComboboxProps = {
    label: string;
    required?: boolean;
    /** The chosen items, in order. New items have no id yet. */
    value: BookCredit[];
    onChange: (value: BookCredit[]) => void;
    /** The options for the current query; filter them here or on the server. */
    options: ComboboxOption[];
    /** Filter `options` by the query here; leave off when the server does it. */
    filterLocally?: boolean;
    onQueryChange?: (query: string) => void;
    /** Shows the label of a chosen item, e.g. a translated genre name. */
    labelOf?: (item: BookCredit) => string;
    placeholder: string;
    morePlaceholder: string;
    toggleLabel: string;
    removeLabel: (label: string) => string;
    countText: (shown: number, query: string) => string;
    noMatchText: (query: string) => string;
    /** Offers to add what staff typed as a new item; leave off to only pick from the options. */
    createText?: (query: string) => string;
    /** Pick one item: choosing another replaces it. */
    single?: boolean;
    /** The most items that can be chosen. */
    maxItems?: number;
    hint: string;
    error?: string;
    loading?: boolean;
};

/**
 * A text box that picks several items from a list, shown as chips, and can
 * add a new item from what staff typed. Follows the ARIA combobox pattern.
 */
export function AdminCombobox({
    label,
    required = false,
    value,
    onChange,
    options,
    filterLocally = false,
    onQueryChange,
    labelOf = (item) => item.name,
    placeholder,
    morePlaceholder,
    toggleLabel,
    removeLabel,
    countText,
    noMatchText,
    createText,
    single = false,
    maxItems,
    hint,
    error,
    loading = false,
}: AdminComboboxProps) {
    const id = useId();
    const inputId = `${id}-input`;
    const listId = `${id}-options`;
    const messageId = `${id}-message`;
    const inputRef = useRef<HTMLInputElement>(null);
    const [query, setQuery] = useState('');
    const [isOpen, setIsOpen] = useState(false);
    const [activeIndex, setActiveIndex] = useState(-1);

    const trimmed = query.trim();
    const needle = trimmed.toLocaleLowerCase();
    const shown = filterLocally
        ? options.filter((option) =>
              (option.label ?? option.name)
                  .toLocaleLowerCase()
                  .includes(needle),
          )
        : options;
    const isChosen = (option: ComboboxOption) =>
        value.some((item) => item.id === option.id);
    const alreadyExists =
        options.some(
            (option) =>
                option.name.toLocaleLowerCase() === needle ||
                (option.label ?? '').toLocaleLowerCase() === needle,
        ) || value.some((item) => labelOf(item).toLocaleLowerCase() === needle);
    const isFull =
        !single && maxItems !== undefined && value.length >= maxItems;
    const canCreate =
        createText !== undefined &&
        trimmed !== '' &&
        !alreadyExists &&
        !loading &&
        !isFull;

    const changeQuery = (next: string) => {
        setQuery(next);
        setActiveIndex(-1);
        setIsOpen(true);
        onQueryChange?.(next);
    };

    const toggle = (option: ComboboxOption) => {
        const picked = { id: option.id, name: option.name };

        if (isChosen(option)) {
            onChange(value.filter((item) => item.id !== option.id));
        } else if (single) {
            onChange([picked]);
        } else if (!isFull) {
            onChange([...value, picked]);
        }

        changeQuery('');
        inputRef.current?.focus();
    };

    const create = () => {
        if (!canCreate) {
            return;
        }

        onChange([...value, { id: null, name: trimmed }]);
        changeQuery('');
        inputRef.current?.focus();
    };

    const remove = (index: number) => {
        onChange(value.filter((_, position) => position !== index));
        inputRef.current?.focus();
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setIsOpen(true);
            setActiveIndex((index) => Math.min(index + 1, shown.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActiveIndex((index) => Math.max(index - 1, -1));
        } else if (event.key === 'Enter') {
            event.preventDefault();

            if (activeIndex >= 0 && shown[activeIndex]) {
                toggle(shown[activeIndex]);
            } else {
                create();
            }
        } else if (event.key === 'Escape') {
            setIsOpen(false);
        } else if (
            event.key === 'Backspace' &&
            query === '' &&
            value.length > 0
        ) {
            remove(value.length - 1);
        }
    };

    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={inputId} className="text-sm font-semibold">
                {label}
                {required && ' *'}
            </label>
            <div
                className="relative"
                onBlur={(event) => {
                    if (!event.currentTarget.contains(event.relatedTarget)) {
                        setIsOpen(false);
                    }
                }}
            >
                <div
                    onClick={() => inputRef.current?.focus()}
                    className={cn(
                        'flex min-h-11 cursor-text flex-wrap items-center gap-1.5 rounded-lg border bg-admin-surface py-[5px] pr-11 pl-1.5 focus-within:outline-3 focus-within:outline-offset-1 focus-within:outline-admin-focus',
                        error
                            ? 'border-admin-danger shadow-[0_0_0_3px_var(--color-admin-danger-soft)]'
                            : 'border-admin-field-border',
                    )}
                >
                    {value.map((item, index) => (
                        <span
                            key={`${item.id ?? 'new'}-${item.name}`}
                            className="inline-flex h-8 items-center gap-0.5 rounded-md bg-admin-primary-soft pr-0.5 pl-2.5 text-sm font-medium whitespace-nowrap text-admin-primary-hover"
                        >
                            {labelOf(item)}
                            <button
                                type="button"
                                onClick={(event) => {
                                    event.stopPropagation();
                                    remove(index);
                                }}
                                aria-label={removeLabel(labelOf(item))}
                                className="flex size-7 cursor-pointer items-center justify-center rounded border-0 bg-transparent text-admin-primary-hover hover:bg-white/60"
                            >
                                <svg
                                    width="14"
                                    height="14"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.4"
                                    strokeLinecap="round"
                                    aria-hidden="true"
                                >
                                    <path d="M6 6l12 12" />
                                    <path d="M18 6L6 18" />
                                </svg>
                            </button>
                        </span>
                    ))}
                    <input
                        ref={inputRef}
                        id={inputId}
                        type="text"
                        role="combobox"
                        autoComplete="off"
                        aria-autocomplete="list"
                        aria-controls={listId}
                        aria-expanded={isOpen}
                        aria-activedescendant={
                            isOpen && activeIndex >= 0
                                ? `${listId}-${activeIndex}`
                                : undefined
                        }
                        aria-invalid={error ? true : undefined}
                        aria-describedby={messageId}
                        placeholder={
                            value.length > 0 ? morePlaceholder : placeholder
                        }
                        value={query}
                        onChange={(event) => changeQuery(event.target.value)}
                        onFocus={() => setIsOpen(true)}
                        onKeyDown={onKeyDown}
                        className="h-8 min-w-[120px] flex-[1_1_160px] border-0 bg-transparent px-2 text-[15px] text-admin-text focus:outline-none"
                    />
                </div>
                <button
                    type="button"
                    tabIndex={-1}
                    onClick={() => {
                        setIsOpen((open) => !open);
                        inputRef.current?.focus();
                    }}
                    aria-label={toggleLabel}
                    className="absolute top-1 right-1 flex size-9 cursor-pointer items-center justify-center rounded-md border-0 bg-transparent text-admin-text-muted hover:bg-admin-surface-sunken"
                >
                    <svg
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M6 9l6 6 6-6" />
                    </svg>
                </button>

                {isOpen && (
                    <div
                        id={listId}
                        role="listbox"
                        aria-multiselectable={!single}
                        aria-label={label}
                        className="absolute top-[calc(100%+4px)] right-0 left-0 z-20 max-h-[264px] overflow-y-auto rounded-lg border border-admin-field-border bg-admin-surface p-1.5 shadow-[0_12px_32px_rgba(15,27,45,0.16)]"
                    >
                        <p className="m-0 px-2.5 pt-1.5 pb-2 text-xs font-semibold tracking-[0.04em] text-admin-text-muted uppercase">
                            {countText(shown.length, trimmed)}
                        </p>
                        {shown.map((option, index) => {
                            const chosen = isChosen(option);

                            return (
                                <div
                                    key={option.id}
                                    id={`${listId}-${index}`}
                                    role="option"
                                    aria-selected={chosen}
                                    tabIndex={-1}
                                    onMouseDown={(event) =>
                                        event.preventDefault()
                                    }
                                    onClick={() => toggle(option)}
                                    className={cn(
                                        'flex min-h-10 w-full cursor-pointer items-center gap-2.5 rounded-md px-2.5 text-left text-sm text-admin-text',
                                        chosen
                                            ? 'bg-[#eef4fc] font-semibold'
                                            : 'bg-admin-surface hover:bg-admin-surface-sunken',
                                        index === activeIndex &&
                                            'outline-2 outline-admin-focus',
                                    )}
                                >
                                    <span
                                        aria-hidden="true"
                                        className={cn(
                                            'flex size-[18px] shrink-0 items-center justify-center rounded border',
                                            chosen
                                                ? 'border-admin-primary bg-admin-primary'
                                                : 'border-admin-field-border bg-admin-surface',
                                        )}
                                    >
                                        <svg
                                            width="12"
                                            height="12"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="#ffffff"
                                            strokeWidth="3"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                        >
                                            <path d="M5 12.5l4.5 4.5L19 7.5" />
                                        </svg>
                                    </span>
                                    <span className="flex min-w-0 flex-col py-1.5">
                                        <span>
                                            {option.label ?? option.name}
                                        </span>
                                        {option.description && (
                                            <span className="text-[13px] font-normal text-admin-text-muted">
                                                {option.description}
                                            </span>
                                        )}
                                    </span>
                                </div>
                            );
                        })}
                        {shown.length === 0 && trimmed !== '' && !loading && (
                            <p className="m-0 p-2.5 text-sm text-admin-text-muted">
                                {noMatchText(trimmed)}
                            </p>
                        )}
                        {canCreate && (
                            <button
                                type="button"
                                onMouseDown={(event) => event.preventDefault()}
                                onClick={create}
                                className="mt-1 flex min-h-10 w-full cursor-pointer items-center gap-2.5 rounded-b-md border-0 border-t border-admin-border bg-admin-surface px-2.5 text-left text-sm font-semibold text-admin-primary hover:bg-admin-surface-sunken"
                            >
                                <svg
                                    width="16"
                                    height="16"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.2"
                                    strokeLinecap="round"
                                    aria-hidden="true"
                                >
                                    <path d="M12 5v14" />
                                    <path d="M5 12h14" />
                                </svg>
                                {createText?.(trimmed)}
                            </button>
                        )}
                    </div>
                )}
            </div>
            <span
                id={messageId}
                className={cn(
                    'text-[13px]',
                    error ? 'text-admin-danger' : 'text-admin-text-muted',
                )}
            >
                {error ?? hint}
            </span>
        </div>
    );
}
