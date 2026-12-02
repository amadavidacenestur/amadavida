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
