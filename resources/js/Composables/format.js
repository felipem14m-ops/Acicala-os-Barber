const tz = 'America/Bogota';

export const money = (value) =>
    new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(value ?? 0);

export const time = (iso) =>
    new Intl.DateTimeFormat('es-CO', { hour: 'numeric', minute: '2-digit', timeZone: tz }).format(new Date(iso));

/** Solo la primera letra en mayúscula: «Domingo, 29 de noviembre» (no «De Noviembre»). */
const upperFirst = (s) => s.charAt(0).toUpperCase() + s.slice(1);

export const longDate = (iso) =>
    upperFirst(new Intl.DateTimeFormat('es-CO', { weekday: 'long', day: 'numeric', month: 'long', timeZone: tz }).format(new Date(iso)));

export const shortDate = (iso) =>
    upperFirst(new Intl.DateTimeFormat('es-CO', { weekday: 'short', day: 'numeric', month: 'short', timeZone: tz }).format(new Date(iso)));

/** 'YYYY-MM-DD' de hoy en la zona de la barbería. */
export const todayISO = () => new Intl.DateTimeFormat('en-CA', { timeZone: tz }).format(new Date());

/** Suma días a 'YYYY-MM-DD' y devuelve 'YYYY-MM-DD'. */
export const addDays = (isoDate, days) => {
    const d = new Date(`${isoDate}T12:00:00`);
    d.setDate(d.getDate() + days);
    return d.toISOString().slice(0, 10);
};

export const dayParts = (isoDate) => {
    const d = new Date(`${isoDate}T12:00:00`);
    return {
        weekday: new Intl.DateTimeFormat('es-CO', { weekday: 'short' }).format(d).replace('.', ''),
        day: d.getDate(),
        month: new Intl.DateTimeFormat('es-CO', { month: 'short' }).format(d).replace('.', ''),
    };
};

export const minutes = (m) => (m >= 60 ? `${Math.floor(m / 60)} h${m % 60 ? ` ${m % 60} min` : ''}` : `${m} min`);

/** "hace 5 min", "hace 2 h", "ayer"… para notificaciones. */
export const relative = (iso) => {
    const diff = (Date.now() - new Date(iso).getTime()) / 1000;
    if (diff < 60) return 'justo ahora';
    if (diff < 3600) return `hace ${Math.floor(diff / 60)} min`;
    if (diff < 86400) return `hace ${Math.floor(diff / 3600)} h`;
    if (diff < 172800) return 'ayer';
    if (diff < 604800) return `hace ${Math.floor(diff / 86400)} días`;
    return new Intl.DateTimeFormat('es-CO', { day: 'numeric', month: 'short', timeZone: tz }).format(new Date(iso));
};

/** WhatsApp: deja solo dígitos y antepone 57 (Colombia) a números locales de 10 dígitos. */
export const whatsappUrl = (phone, text = '') => {
    let digits = String(phone ?? '').replace(/\D/g, '');
    if (!digits) return null;
    if (digits.length === 10) digits = `57${digits}`;
    return `https://wa.me/${digits}${text ? `?text=${encodeURIComponent(text)}` : ''}`;
};
