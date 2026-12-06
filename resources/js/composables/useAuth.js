import { computed } from 'vue'

export function useAuth() {
    const user = computed(() => {
        try {
            const raw = localStorage.getItem('user')
            return raw ? JSON.parse(raw) : null
        } catch {
            return null
        }
    })

    const isAdmin = computed(() => {
        const u = user.value
        if (!u) return false
        if (Array.isArray(u.roles)) {
            return u.roles.some((r) => (r.name || r) === 'admin')
        }
        return u.role === 'admin'
    })

    return { user, isAdmin }
}
