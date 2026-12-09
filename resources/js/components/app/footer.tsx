export function AppFooter() {
    return (
        <footer className="border-t border-[var(--cp-border)] bg-[var(--cp-surface)]">
            <div className="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-6 text-sm text-[var(--cp-text-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>&copy; {new Date().getFullYear()} ClassPilot. All rights reserved.</p>
                <p>School management for modern classrooms.</p>
            </div>
        </footer>
    );
}
