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
