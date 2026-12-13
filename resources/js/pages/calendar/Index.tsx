import { router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Field, FieldError } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface Occurrence {
    eventId: number;
    title: string;
    description: string | null;
    location: string | null;
    category: string;
    categoryLabel: string;
    isAllDay: boolean;
    scopeLabel: string;
    recurrenceSummary: string;
    sendReminderEmail: boolean;
    reminderMinutesBefore: number | null;
    canDelete: boolean;
    occurrenceDate: string;
    startsAtLabel: string;
    endsAtLabel: string;
    dateTimeLabel: string;
}

interface CalendarDay {
    dateKey: string;
    dayNumber: number;
    inMonth: boolean;
    isToday: boolean;
    occurrences: Occurrence[];
}

interface OptionItem {
    value: string;
    label: string;
}

interface CalendarIndexProps extends PageProps {
    timezone: string;
    activeMonth: string;
    month: string;
    previousMonth: string;
    nextMonth: string;
    selectedCategory: string;
    days: CalendarDay[];
    monthOccurrences: Occurrence[];
    categories: OptionItem[];
    frequencies: OptionItem[];
    canCreate: boolean;
    isSchoolAdmin: boolean;
    manageableClasses: { id: number; label: string }[];
    manageableSections: { id: number; label: string }[];
}

const inputClass =
    'mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
const submitClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-60';
const navButtonClass =
    'px-3 py-1.5 text-sm font-medium rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface)] hover:bg-[var(--cp-surface-muted)] cursor-pointer';
const dangerButtonClass =
    'px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';

const categoryBadgeClasses: Record<string, string> = {
    school_event:
        'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary-text)]',
    holiday: 'border-[var(--cp-success)] bg-[var(--cp-success-soft)] text-[var(--cp-success-text)]',
    exam: 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] text-[var(--cp-danger-text)]',
    class_session: 'border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-[var(--cp-text)]',
    meeting: 'border-[var(--cp-warning)] bg-[var(--cp-warning-soft)] text-[var(--cp-warning-text)]',
};

const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

function monthUrl(month: string | null, category: string): string {
    const params = new URLSearchParams();
    if (month) {
        params.set('month', month);
    }
    if (category) {
        params.set('category', category);
    }
    const qs = params.toString();
    return `/calendar${qs ? `?${qs}` : ''}`;
}

export default function CalendarIndex({
    timezone,
    activeMonth,
    month,
    previousMonth,
    nextMonth,
    selectedCategory,
    days,
    monthOccurrences,
    categories,
    frequencies,
    canCreate,
    isSchoolAdmin,
    manageableClasses,
    manageableSections,
}: CalendarIndexProps) {
    const { errors, flash } = usePage<CalendarIndexProps>().props;
    const [frequency, setFrequency] = useState('none');
    const [sendReminder, setSendReminder] = useState(false);
    const [filterCategory, setFilterCategory] = useState(selectedCategory);

    const eventForm = useForm({
        title: '',
        description: '',
        location: '',
        category: 'school_event',
        starts_at: `${month}-01T09:00`,
        ends_at: `${month}-01T10:00`,
        is_all_day: false,
        school_class_id: '',
        section_id: '',
        recurrence_frequency: 'none',
        recurrence_interval: '1',
        recurrence_until: '',
        recurrence_count: '',
        send_reminder_email: false,
        reminder_minutes_before: '60',
    });

    const submitEvent = () => {
        eventForm.transform((data) => ({
            ...data,
            school_class_id: data.school_class_id === '' ? null : data.school_class_id,
            section_id: data.section_id === '' ? null : data.section_id,
            description: data.description === '' ? null : data.description,
            location: data.location === '' ? null : data.location,
            recurrence_interval:
                data.recurrence_frequency === 'none' || data.recurrence_interval === ''
                    ? null
                    : data.recurrence_interval,
            recurrence_until:
                data.recurrence_frequency === 'none' || data.recurrence_until === ''
                    ? null
                    : data.recurrence_until,
            recurrence_count:
                data.recurrence_frequency === 'none' || data.recurrence_count === ''
                    ? null
                    : data.recurrence_count,
            send_reminder_email: data.send_reminder_email,
            reminder_minutes_before: data.send_reminder_email ? data.reminder_minutes_before : null,
        }));
        eventForm.post('/calendar/events', {
            preserveScroll: true,
            preserveState: false,
            onSuccess: () => {
                eventForm.reset();
                setFrequency('none');
                setSendReminder(false);
            },
        });
    };

    const deleteEvent = (eventId: number) => {
        router.delete(`/calendar/events/${eventId}`, {
            preserveScroll: true,
            preserveState: false,
        });
    };

    return (
        <AppLayout title="School Calendar">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            School Calendar
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            {activeMonth} &middot; Timezone: {timezone}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            className={navButtonClass}
                            onClick={() =>
                                router.get(monthUrl(previousMonth, selectedCategory), {
                                    preserveState: false,
                                })
                            }
                        >
                            Previous Month
                        </button>
                        <button
                            type="button"
                            className={navButtonClass}
                            onClick={() => router.get(monthUrl(null, selectedCategory))}
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            className={navButtonClass}
                            onClick={() =>
                                router.get(monthUrl(nextMonth, selectedCategory), {
                                    preserveState: false,
                                })
                            }
                        >
                            Next Month
                        </button>
                    </div>
                </div>

                {flash.status && (
                    <div
                        role="status"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-success)] bg-[var(--cp-success-soft)] px-4 py-3 text-sm font-medium text-[var(--cp-text)]"
                    >
                        {flash.status}
                    </div>
                )}
                {Object.keys(errors).length > 0 && (
                    <div
                        role="alert"
                        className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] px-4 py-3 text-sm text-[var(--cp-danger-text)]"
                    >
                        {Object.values(errors).map((message) => (
                            <p key={message}>{message}</p>
                        ))}
                    </div>
                )}

                <form
                    className="flex flex-wrap items-end gap-3 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-4"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/calendar',
                            {
                                month,
                                ...(filterCategory ? { category: filterCategory } : {}),
                            },
                            { preserveState: false },
                        );
                    }}
                >
                    <Field label="Category" htmlFor="calendar_filter_category">
                        <select
                            id="calendar_filter_category"
                            className={cn(inputClass, 'mt-0')}
                            value={filterCategory}
                            onChange={(e) => setFilterCategory(e.target.value)}
                        >
                            <option value="">All Categories</option>
                            {categories.map((category) => (
                                <option key={category.value} value={category.value}>
                                    {category.label}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Button type="submit" variant="secondary">
                        Filter
                    </Button>
                </form>

                {canCreate && (
                    <section className={cardClass}>
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Schedule New Event
                        </h2>
                        <form
                            className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3"
                            onSubmit={(e) => {
                                e.preventDefault();
                                submitEvent();
                            }}
                        >
                            <div className="lg:col-span-2">
                                <Field
                                    label="Event Title"
                                    htmlFor="event_title"
                                    error={errors.title}
                                >
                                    <input
                                        id="event_title"
                                        type="text"
                                        required
                                        maxLength={160}
                                        value={eventForm.data.title}
                                        onChange={(e) => eventForm.setData('title', e.target.value)}
                                        placeholder="e.g. Parent-Teacher Conference"
                                        className={inputClass}
                                    />
                                </Field>
                            </div>

                            <Field
                                label="Event Category"
                                htmlFor="event_category"
                                error={errors.category}
                            >
                                <select
                                    id="event_category"
                                    required
                                    value={eventForm.data.category}
                                    onChange={(e) => eventForm.setData('category', e.target.value)}
                                    className={inputClass}
                                >
                                    {categories.map((category) => (
                                        <option key={category.value} value={category.value}>
                                            {category.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <Field
                                label="Starts At"
                                htmlFor="event_starts_at"
                                error={errors.starts_at}
                            >
                                <input
                                    id="event_starts_at"
                                    type="datetime-local"
                                    required
                                    value={eventForm.data.starts_at}
                                    onChange={(e) => eventForm.setData('starts_at', e.target.value)}
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Ends At" htmlFor="event_ends_at" error={errors.ends_at}>
                                <input
                                    id="event_ends_at"
                                    type="datetime-local"
                                    required
                                    value={eventForm.data.ends_at}
                                    onChange={(e) => eventForm.setData('ends_at', e.target.value)}
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Location (Optional)" htmlFor="event_location">
                                <input
                                    id="event_location"
                                    type="text"
                                    maxLength={160}
                                    value={eventForm.data.location}
                                    onChange={(e) => eventForm.setData('location', e.target.value)}
                                    placeholder="e.g. Auditorium / Room 101"
                                    className={inputClass}
                                />
                            </Field>

                            {manageableClasses.length > 0 && (
                                <Field
                                    label={
                                        isSchoolAdmin
                                            ? 'Class (Optional)'
                                            : 'Class (Required unless section advised)'
                                    }
                                    htmlFor="event_school_class_id"
                                    error={errors.school_class_id}
                                >
                                    <select
                                        id="event_school_class_id"
                                        value={eventForm.data.school_class_id}
                                        onChange={(e) =>
                                            eventForm.setData('school_class_id', e.target.value)
                                        }
                                        className={inputClass}
                                    >
                                        <option value="">
                                            {isSchoolAdmin
                                                ? 'All School / Section Scope'
                                                : 'Select class...'}
                                        </option>
                                        {manageableClasses.map((classItem) => (
                                            <option key={classItem.id} value={classItem.id}>
                                                {classItem.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            )}

                            {manageableSections.length > 0 && (
                                <Field
                                    label="Section (Optional)"
                                    htmlFor="event_section_id"
                                    error={errors.section_id}
                                >
                                    <select
                                        id="event_section_id"
                                        value={eventForm.data.section_id}
                                        onChange={(e) =>
                                            eventForm.setData('section_id', e.target.value)
                                        }
                                        className={inputClass}
                                    >
                                        <option value="">None / From Class</option>
                                        {manageableSections.map((section) => (
                                            <option key={section.id} value={section.id}>
                                                {section.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            )}

                            <Field label="Recurrence" htmlFor="event_recurrence_frequency">
                                <select
                                    id="event_recurrence_frequency"
                                    value={eventForm.data.recurrence_frequency}
                                    onChange={(e) => {
                                        eventForm.setData('recurrence_frequency', e.target.value);
                                        setFrequency(e.target.value);
                                    }}
                                    className={inputClass}
                                >
                                    {frequencies.map((freq) => (
                                        <option key={freq.value} value={freq.value}>
                                            {freq.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            {frequency !== 'none' && (
                                <div className="grid grid-cols-1 gap-4 rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-surface-muted)] p-3 sm:grid-cols-3 lg:col-span-3">
                                    <Field
                                        label="Repeat Every (N intervals)"
                                        htmlFor="event_recurrence_interval"
                                        error={errors.recurrence_interval}
                                    >
                                        <input
                                            id="event_recurrence_interval"
                                            type="number"
                                            min={1}
                                            max={52}
                                            value={eventForm.data.recurrence_interval}
                                            onChange={(e) =>
                                                eventForm.setData(
                                                    'recurrence_interval',
                                                    e.target.value,
                                                )
                                            }
                                            className={inputClass}
                                        />
                                    </Field>
                                    <Field
                                        label="Repeat Until Date (Optional)"
                                        htmlFor="event_recurrence_until"
                                        error={errors.recurrence_until}
                                    >
                                        <input
                                            id="event_recurrence_until"
                                            type="date"
                                            value={eventForm.data.recurrence_until}
                                            onChange={(e) =>
                                                eventForm.setData(
                                                    'recurrence_until',
                                                    e.target.value,
                                                )
                                            }
                                            className={inputClass}
                                        />
                                    </Field>
                                    <Field
                                        label="Max Occurrences (Optional)"
                                        htmlFor="event_recurrence_count"
                                    >
                                        <input
                                            id="event_recurrence_count"
                                            type="number"
                                            min={1}
                                            max={365}
                                            value={eventForm.data.recurrence_count}
                                            onChange={(e) =>
                                                eventForm.setData(
                                                    'recurrence_count',
                                                    e.target.value,
                                                )
                                            }
                                            className={inputClass}
                                        />
                                    </Field>
                                </div>
                            )}

                            <div className="md:col-span-2 lg:col-span-3">
                                <Field label="Description (Optional)" htmlFor="event_description">
                                    <textarea
                                        id="event_description"
                                        rows={2}
                                        value={eventForm.data.description}
                                        onChange={(e) =>
                                            eventForm.setData('description', e.target.value)
                                        }
                                        className={inputClass}
                                    />
                                </Field>
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-4 md:col-span-2 lg:col-span-3">
                                <div className="flex flex-wrap items-center gap-4">
                                    <label className="inline-flex items-center gap-2 text-xs font-medium text-[var(--cp-text)]">
                                        <input
                                            type="checkbox"
                                            checked={eventForm.data.is_all_day}
                                            onChange={(e) =>
                                                eventForm.setData('is_all_day', e.target.checked)
                                            }
                                            className="rounded border-[var(--cp-border)]"
                                        />
                                        All-day event
                                    </label>
                                    <label className="inline-flex items-center gap-2 text-xs font-medium text-[var(--cp-text)]">
                                        <input
                                            type="checkbox"
                                            checked={eventForm.data.send_reminder_email}
                                            onChange={(e) => {
                                                eventForm.setData(
                                                    'send_reminder_email',
                                                    e.target.checked,
                                                );
                                                setSendReminder(e.target.checked);
                                            }}
                                            className="rounded border-[var(--cp-border)]"
                                        />
                                        Queue reminder email
                                    </label>
                                    {sendReminder && (
                                        <div className="inline-flex items-center gap-2">
                                            <label
                                                htmlFor="event_reminder_minutes"
                                                className="text-xs text-[var(--cp-text-muted)]"
                                            >
                                                Lead time
                                            </label>
                                            <select
                                                id="event_reminder_minutes"
                                                value={eventForm.data.reminder_minutes_before}
                                                onChange={(e) =>
                                                    eventForm.setData(
                                                        'reminder_minutes_before',
                                                        e.target.value,
                                                    )
                                                }
                                                className="rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-2 py-1 text-xs"
                                            >
                                                <option value="15">15 minutes before</option>
                                                <option value="60">1 hour before</option>
                                                <option value="1440">1 day before</option>
                                            </select>
                                        </div>
                                    )}
                                </div>

                                <button type="submit" className={submitClass}>
                                    Add Event
                                </button>
                            </div>
                            <FieldError message={errors.reminder_minutes_before} />
                        </form>
                    </section>
                )}

                <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                    <div className="hidden border-b border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-xs font-medium uppercase tracking-wide text-[var(--cp-text-muted)] md:grid md:grid-cols-7">
                        {WEEKDAYS.map((weekday) => (
                            <div key={weekday} className="px-3 py-2">
                                {weekday}
                            </div>
                        ))}
                    </div>
                    <div className="grid grid-cols-1 gap-px bg-[var(--cp-border)] md:grid-cols-7 md:divide-y-0 md:gap-px">
                        {days.map((day) => (
                            <div
                                key={day.dateKey}
                                className={cn(
                                    'min-h-28 p-2.5',
                                    day.inMonth
                                        ? 'bg-[var(--cp-surface)]'
                                        : 'bg-[var(--cp-surface-muted)]/60',
                                )}
                            >
                                <div className="flex items-center justify-between">
                                    <span
                                        className={cn(
                                            'text-xs font-semibold',
                                            day.isToday
                                                ? 'rounded bg-[var(--cp-primary)] px-1.5 py-0.5 text-white'
                                                : day.inMonth
                                                  ? 'text-[var(--cp-text)]'
                                                  : 'text-[var(--cp-text-muted)]',
                                        )}
                                    >
                                        {day.dayNumber}
                                    </span>
                                </div>
                                <div className="mt-1.5 space-y-1">
                                    {day.occurrences.map((occurrence, index) => (
                                        <div
                                            key={`${occurrence.eventId}-${occurrence.occurrenceDate}-${index}`}
                                            className={cn(
                                                'truncate rounded border px-1.5 py-1 text-[11px] leading-tight',
                                                categoryBadgeClasses[occurrence.category] ??
                                                    categoryBadgeClasses.school_event,
                                            )}
                                            title={occurrence.title}
                                        >
                                            <div className="truncate font-medium">
                                                {occurrence.title}
                                            </div>
                                            <div>
                                                {occurrence.isAllDay
                                                    ? 'All day'
                                                    : occurrence.startsAtLabel}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </div>
                </section>

                <section className="overflow-hidden rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)]">
                    <div className="border-b border-[var(--cp-border)] px-5 py-4">
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Agenda for {activeMonth}
                        </h2>
                    </div>
                    <div className="divide-y divide-[var(--cp-border)]">
                        {monthOccurrences.length === 0 ? (
                            <p className="px-5 py-6 text-sm text-[var(--cp-text-muted)]">
                                No events scheduled for {activeMonth}.
                            </p>
                        ) : (
                            monthOccurrences.map((occurrence, index) => (
                                <div
                                    key={`${occurrence.eventId}-${occurrence.occurrenceDate}-${index}`}
                                    className="flex flex-wrap items-start justify-between gap-4 px-5 py-4"
                                >
                                    <div className="space-y-1.5">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span
                                                className={cn(
                                                    'inline-flex items-center gap-1 rounded-[var(--cp-radius-sm)] border px-2 py-0.5 text-xs font-medium',
                                                    categoryBadgeClasses[occurrence.category] ??
                                                        categoryBadgeClasses.school_event,
                                                )}
                                            >
                                                {occurrence.categoryLabel}
                                            </span>
                                            <h3 className="text-sm font-semibold text-[var(--cp-text)]">
                                                {occurrence.title}
                                            </h3>
                                            <span className="text-xs text-[var(--cp-text-muted)]">
                                                &middot; {occurrence.scopeLabel}
                                            </span>
                                        </div>
                                        <p className="text-xs text-[var(--cp-text-muted)]">
                                            {occurrence.dateTimeLabel} &ndash;{' '}
                                            {occurrence.endsAtLabel}
                                            {occurrence.location ? ` · ${occurrence.location}` : ''}
                                            {' · '}
                                            {occurrence.recurrenceSummary}
                                            {occurrence.sendReminderEmail &&
                                            occurrence.reminderMinutesBefore !== null
                                                ? ` · Reminder ${occurrence.reminderMinutesBefore}m prior`
                                                : ''}
                                        </p>
                                        {occurrence.description && (
                                            <p className="text-sm text-[var(--cp-text)]">
                                                {occurrence.description}
                                            </p>
                                        )}
                                    </div>

                                    {occurrence.canDelete && (
                                        <button
                                            type="button"
                                            onClick={() => deleteEvent(occurrence.eventId)}
                                            className={dangerButtonClass}
                                        >
                                            Delete Event
                                        </button>
                                    )}
                                </div>
                            ))
                        )}
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
