export const parseApiError = (error, fallbackMessage = 'An unexpected error occurred.') => {
    const responseData = error?.response?.data || {}

    if (error?.response?.status === 422) {
        const errors = responseData.errors || {}
        const message = Object.keys(errors).length === 0 ? (responseData.message || fallbackMessage) : ''

        return { errors, message }
    }

    return {
        errors: {},
        message: responseData.message || fallbackMessage,
    }
}
