import { router, useForm, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/app/form-field';
import { cn } from '@/lib/utils';

interface AnnouncementItem {
    id: number;
    title: string;
    body: string;
    isPinned: boolean;
    audienceSummary: string;
    authorName: string;
    publishedAtLabel: string | null;
    emailDispatched: boolean;
    emailRecipientsCount: number | null;
    canUpdate: boolean;
    canDelete: boolean;
}

interface OptionItem {
    value: string;
    label: string;
}

interface AnnouncementsIndexProps extends PageProps {
    announcements: AnnouncementItem[];
    selectedAudience: string;
    search: string;
    audiences: OptionItem[];
    canCreate: boolean;
    isSchoolAdmin: boolean;
    manageableAudiences: OptionItem[];
    manageableClasses: { id: number; label: string }[];
    manageableSections: { id: number; label: string }[];
}

const inputClass =
    'mt-1 block w-full rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] bg-[var(--cp-bg)] px-3 py-2 text-sm text-[var(--cp-text)] focus-visible:outline-2 focus-visible:outline-[var(--cp-primary)] focus-visible:outline-offset-1';
const cardClass =
    'rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5';
const submitClass =
    'px-4 py-2 text-sm font-medium rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary)] text-white hover:bg-[var(--cp-primary-hover)] cursor-pointer disabled:opacity-60';
const smallButtonClass =
    'px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-border)] hover:bg-[var(--cp-surface-muted)] cursor-pointer';
const primarySmallButtonClass =
    'px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-primary)] text-[var(--cp-primary-text)] hover:bg-[var(--cp-primary-soft)] cursor-pointer';
const dangerSmallButtonClass =
    'px-2.5 py-1 text-xs rounded-[var(--cp-radius-sm)] border border-[var(--cp-danger)] text-[var(--cp-danger-text)] hover:bg-[var(--cp-danger-soft)] cursor-pointer';

export default function AnnouncementsIndex({
    announcements,
    selectedAudience,
    search,
    audiences,
    canCreate,
    isSchoolAdmin,
    manageableAudiences,
    manageableClasses,
    manageableSections,
}: AnnouncementsIndexProps) {
    const { errors, flash } = usePage<AnnouncementsIndexProps>().props;
    const [filterAudience, setFilterAudience] = useState(selectedAudience);
    const [filterSearch, setFilterSearch] = useState(search);

    const announcementForm = useForm({
        title: '',
        audience: manageableAudiences[0]?.value ?? '',
        section_id: '',
        school_class_id: '',
        body: '',
        is_pinned: false,
        send_email: true,
    });

    const audience = announcementForm.data.audience;

    const submitAnnouncement = () => {
        announcementForm.transform((data) => ({
            ...data,
            section_id:
                data.audience === 'section' && data.section_id !== '' ? data.section_id : null,
            school_class_id:
                data.audience === 'school_class' && data.school_class_id !== ''
                    ? data.school_class_id
                    : null,
            is_pinned: isSchoolAdmin ? data.is_pinned : false,
        }));
        announcementForm.post('/announcements', {
            preserveScroll: true,
            preserveState: false,
            onSuccess: () => announcementForm.reset('body'),
        });
    };

    const applyFilters = () => {
        router.get(
            '/announcements',
            {
                ...(filterAudience ? { audience: filterAudience } : {}),
                ...(filterSearch.trim() !== '' ? { search: filterSearch.trim() } : {}),
            },
            { preserveState: false },
        );
    };

    const togglePin = (id: number) => {
        router.patch(
            `/announcements/${id}/pin`,
            {},
            {
                preserveScroll: true,
                preserveState: false,
            },
        );
    };

    const sendEmail = (id: number) => {
        router.post(
            `/announcements/${id}/send-email`,
            {},
            {
                preserveScroll: true,
                preserveState: false,
            },
        );
    };

    const deleteAnnouncement = (id: number) => {
        router.delete(`/announcements/${id}`, {
            preserveScroll: true,
            preserveState: false,
        });
    };

    return (
        <AppLayout title="Announcements">
            <div className="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight text-[var(--cp-text)]">
                            Announcements
                        </h1>
                        <p className="mt-1 text-sm text-[var(--cp-text-muted)]">
                            School-wide and class communications with optional queued email
                            notifications.
                        </p>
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
                        applyFilters();
                    }}
                >
                    <div className="min-w-48">
                        <Field label="Audience" htmlFor="filter_audience">
                            <select
                                id="filter_audience"
                                className={cn(inputClass, 'mt-0')}
                                value={filterAudience}
                                onChange={(e) => setFilterAudience(e.target.value)}
                            >
                                <option value="">All Audiences</option>
                                {audiences.map((aud) => (
                                    <option key={aud.value} value={aud.value}>
                                        {aud.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>
                    <div className="min-w-52 flex-1">
                        <Field label="Search" htmlFor="filter_search">
                            <input
                                id="filter_search"
                                type="search"
                                value={filterSearch}
                                onChange={(e) => setFilterSearch(e.target.value)}
                                placeholder="Search title or message..."
                                className={cn(inputClass, 'mt-0')}
                            />
                        </Field>
                    </div>
                    <Button type="submit" variant="secondary">
                        Filter
                    </Button>
                </form>

                {canCreate && (
                    <section className={cardClass}>
                        <h2 className="text-base font-semibold text-[var(--cp-text)]">
                            Post New Announcement
                        </h2>
                        <form
                            className="mt-4 space-y-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                submitAnnouncement();
                            }}
                        >
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div className="md:col-span-2">
                                    <Field
                                        label="Title"
                                        htmlFor="announcement_title"
                                        error={errors.title}
                                    >
                                        <input
                                            id="announcement_title"
                                            type="text"
                                            required
                                            maxLength={180}
                                            value={announcementForm.data.title}
                                            onChange={(e) =>
                                                announcementForm.setData('title', e.target.value)
                                            }
                                            placeholder="e.g. Midterm Schedule & Early Dismissal"
                                            className={inputClass}
                                        />
                                    </Field>
                                </div>

                                <Field
                                    label="Audience"
                                    htmlFor="announcement_audience"
                                    error={errors.audience}
                                >
                                    <select
                                        id="announcement_audience"
                                        required
                                        value={announcementForm.data.audience}
                                        onChange={(e) =>
                                            announcementForm.setData('audience', e.target.value)
                                        }
                                        className={inputClass}
                                    >
                                        {manageableAudiences.map((aud) => (
                                            <option key={aud.value} value={aud.value}>
                                                {aud.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>

                            {audience === 'section' && (
                                <Field
                                    label="Target Section"
                                    htmlFor="announcement_section_id"
                                    error={errors.section_id}
                                >
                                    <select
                                        id="announcement_section_id"
                                        value={announcementForm.data.section_id}
                                        onChange={(e) =>
                                            announcementForm.setData('section_id', e.target.value)
                                        }
                                        className={inputClass}
                                    >
                                        <option value="">Select section...</option>
                                        {manageableSections.map((section) => (
                                            <option key={section.id} value={section.id}>
                                                {section.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            )}

                            {audience === 'school_class' && (
                                <Field
                                    label="Target Class"
                                    htmlFor="announcement_school_class_id"
                                    error={errors.school_class_id}
                                >
                                    <select
                                        id="announcement_school_class_id"
                                        value={announcementForm.data.school_class_id}
                                        onChange={(e) =>
                                            announcementForm.setData(
                                                'school_class_id',
                                                e.target.value,
                                            )
                                        }
                                        className={inputClass}
                                    >
                                        <option value="">Select class...</option>
                                        {manageableClasses.map((classItem) => (
                                            <option key={classItem.id} value={classItem.id}>
                                                {classItem.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            )}

                            <Field label="Message" htmlFor="announcement_body" error={errors.body}>
                                <textarea
                                    id="announcement_body"
                                    rows={3}
                                    required
                                    value={announcementForm.data.body}
                                    onChange={(e) =>
                                        announcementForm.setData('body', e.target.value)
                                    }
                                    className={inputClass}
                                />
                            </Field>

                            <div className="flex flex-wrap items-center justify-between gap-4">
                                <div className="flex flex-wrap items-center gap-4">
                                    {isSchoolAdmin && (
                                        <label className="inline-flex items-center gap-2 text-xs font-medium text-[var(--cp-text)]">
                                            <input
                                                type="checkbox"
                                                checked={announcementForm.data.is_pinned}
                                                onChange={(e) =>
                                                    announcementForm.setData(
                                                        'is_pinned',
                                                        e.target.checked,
                                                    )
                                                }
                                                className="rounded border-[var(--cp-border)]"
                                            />
                                            Pin announcement to top
                                        </label>
                                    )}
                                    <label className="inline-flex items-center gap-2 text-xs font-medium text-[var(--cp-text)]">
                                        <input
                                            type="checkbox"
                                            checked={announcementForm.data.send_email}
                                            onChange={(e) =>
                                                announcementForm.setData(
                                                    'send_email',
                                                    e.target.checked,
                                                )
                                            }
                                            className="rounded border-[var(--cp-border)]"
                                        />
                                        Send email notification to audience
                                    </label>
                                </div>

                                <button type="submit" className={submitClass}>
                                    Publish Announcement
                                </button>
                            </div>
                        </form>
                    </section>
                )}

                <div className="space-y-4">
                    {announcements.length === 0 ? (
                        <div className="rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-8 text-center text-sm text-[var(--cp-text-muted)]">
                            No announcements match the selected filters.
                        </div>
                    ) : (
                        announcements.map((announcement) => (
                            <article
                                key={announcement.id}
                                className="space-y-3 rounded-[var(--cp-radius-md)] border border-[var(--cp-border)] bg-[var(--cp-surface)] p-5"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            {announcement.isPinned && (
                                                <span className="inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-warning-soft)] px-2 py-0.5 text-xs font-medium text-[var(--cp-warning-text)]">
                                                    Pinned
                                                </span>
                                            )}
                                            <span className="inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-primary-soft)] px-2 py-0.5 text-xs font-medium text-[var(--cp-primary-text)]">
                                                {announcement.audienceSummary}
                                            </span>
                                            {announcement.emailDispatched && (
                                                <span className="inline-flex rounded-[var(--cp-radius-sm)] bg-[var(--cp-success-soft)] px-2 py-0.5 text-xs font-medium text-[var(--cp-success-text)]">
                                                    Emailed to {announcement.emailRecipientsCount}{' '}
                                                    recipients
                                                </span>
                                            )}
                                        </div>
                                        <h2 className="text-lg font-semibold text-[var(--cp-text)]">
                                            {announcement.title}
                                        </h2>
                                        <p className="text-xs text-[var(--cp-text-muted)]">
                                            By {announcement.authorName}
                                            {announcement.publishedAtLabel
                                                ? ` · ${announcement.publishedAtLabel}`
                                                : ''}
                                        </p>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        {announcement.canUpdate && isSchoolAdmin && (
                                            <button
                                                type="button"
                                                onClick={() => togglePin(announcement.id)}
                                                className={smallButtonClass}
                                            >
                                                {announcement.isPinned ? 'Unpin' : 'Pin'}
                                            </button>
                                        )}
                                        {announcement.canUpdate &&
                                            !announcement.emailDispatched && (
                                                <button
                                                    type="button"
                                                    onClick={() => sendEmail(announcement.id)}
                                                    className={primarySmallButtonClass}
                                                >
                                                    Send Email
                                                </button>
                                            )}
                                        {announcement.canDelete && (
                                            <button
                                                type="button"
                                                onClick={() => deleteAnnouncement(announcement.id)}
                                                className={dangerSmallButtonClass}
                                            >
                                                Delete
                                            </button>
                                        )}
                                    </div>
                                </div>

                                <div className="whitespace-pre-line text-sm text-[var(--cp-text)]">
                                    {announcement.body}
                                </div>
                            </article>
                        ))
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
