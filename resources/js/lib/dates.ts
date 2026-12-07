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

const messageDayKeyFormat = new Intl.DateTimeFormat('en-CA', {
    timeZone: slotTimeZone,
});

const messageDayFormat = new Intl.DateTimeFormat('pt-BR', {
    weekday: 'long',
    day: '2-digit',
    month: '2-digit',
    timeZone: slotTimeZone,
});

const shortDayFormat = new Intl.DateTimeFormat('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    timeZone: slotTimeZone,
});

export function messageDayKey(value: string): string {
    return messageDayKeyFormat.format(new Date(value));
}

function relativeDay(value: string): 'Hoje' | 'Ontem' | null {
    const day = messageDayKey(value);
    const now = Date.now();

    if (day === messageDayKeyFormat.format(now)) {
        return 'Hoje';
    }

    if (day === messageDayKeyFormat.format(now - 86_400_000)) {
        return 'Ontem';
    }

    return null;
}

export function formatMessageDay(value: string): string {
    return relativeDay(value) ?? messageDayFormat.format(new Date(value));
}

export function formatMessageClock(value: string): string {
    return slotTimeFormat.format(new Date(value));
}

export function formatConversationTime(value: string): string {
    const day = relativeDay(value);

    if (day === 'Hoje') {
        return formatMessageClock(value);
    }

    return day ?? shortDayFormat.format(new Date(value));
}
