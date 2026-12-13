import { computed, ref } from 'vue'
import english from './locales/en.json'
import german from './locales/de.json'

const saved = document.cookie.match(/(?:^|; )battle_language=(de|en)(?:;|$)/)?.[1]
export const language = ref(saved ?? (/^de(-|$)/i.test(navigator.language) ? 'de' : 'en'))
export const locale = computed(() => (language.value === 'de' ? 'de-DE' : 'en-GB'))
document.documentElement.lang = language.value

export function selectLanguage(value) {
    language.value = value
    document.documentElement.lang = value
    document.cookie = `battle_language=${value}; Max-Age=31536000; Path=/; SameSite=Lax`
    navigator.serviceWorker
        ?.getRegistration()
        .then((registration) => registration?.active?.postMessage({ language: value }))
}

export function t(key, params = {}) {
    const catalogue = language.value === 'de' ? german : english
    return (catalogue[key] ?? key).replace(/\{(\w+)\}/g, (_, name) => params[name])
}

export function formatter(type, options) {
    const instance = computed(() => new type(locale.value, options))
    return { format: (value) => instance.value.format(value) }
}
