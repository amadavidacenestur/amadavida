const dateLabel = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'full',
    timeZone: 'UTC',
});
export function describeDate(date: string) {
    return dateLabel.format(new Date(date + 'T00:00:00Z'));
}

export function describeMoment(timestamp: string) {
    const [date, time] = timestamp.split('T');
    return `${describeDate(date)} a las ${time}`;
}

const shortDateLabel = new Intl.DateTimeFormat('es-EC', {
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
});

export function describeShortMoment(timestamp: string) {
    const [date, time] = timestamp.split('T');
    return `${shortDateLabel.format(new Date(date + 'T00:00:00Z'))}, ${time}`;
}

const quitoDate = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'America/Guayaquil',
});

export function todayInQuito() {
    return quitoDate.format(new Date());
}

const compactCalendarLabel = new Intl.DateTimeFormat('es-EC', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

export function describeCompactDate(date: string) {
    const parts = compactCalendarLabel.formatToParts(
        new Date(date + 'T00:00:00Z'),
    );
    const part = (type: Intl.DateTimeFormatPartTypes) =>
        parts.find((item) => item.type === type)?.value.replace(/\.$/, '') ??
        '';
    const weekday = part('weekday');
    return `${weekday.charAt(0).toLocaleUpperCase('es-EC')}${weekday.slice(1)}, ${part('day')} de ${part('month')}, ${part('year')}`;
}

export function describeCompactMoment(timestamp: string) {
    const [date, time] = timestamp.split('T');
    return `${describeCompactDate(date)} a las ${time}`;
}
