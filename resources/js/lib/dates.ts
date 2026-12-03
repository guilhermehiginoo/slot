const dateFormat = new Intl.DateTimeFormat('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
});

export function formatDate(value: string): string {
    return dateFormat.format(new Date(value));
}

const slotTimeZone = 'America/Fortaleza';

const slotDayFormat = new Intl.DateTimeFormat('pt-BR', {
    weekday: 'short',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    timeZone: slotTimeZone,
});

const slotTimeFormat = new Intl.DateTimeFormat('pt-BR', {
    hour: '2-digit',
    minute: '2-digit',
    timeZone: slotTimeZone,
});

export function formatSlotPeriod(startsAt: string, endsAt: string): string {
    const start = new Date(startsAt);
    const end = new Date(endsAt);

    return `${slotDayFormat.format(start)} · ${slotTimeFormat.format(start)}–${slotTimeFormat.format(end)}`;
}

const messageDateFormat = new Intl.DateTimeFormat('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: slotTimeZone,
});

export function formatMessageTime(value: string): string {
    return messageDateFormat.format(new Date(value)).replace(',', ' ·');
}
