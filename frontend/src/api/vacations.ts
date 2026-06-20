import http from './http'

export const vacationApi = {
  list(params = {}) {
    return http.get('/vacations', { params })
  },
  get(uuid: string) {
    return http.get(`/vacations/${uuid}`)
  },
  create(data: object) {
    return http.post('/vacations', data)
  },
  approveByManager(uuid: string, comments = '') {
    return http.post(`/vacations/${uuid}/approve/manager`, { comments })
  },
  approveByHr(uuid: string, comments = '') {
    return http.post(`/vacations/${uuid}/approve/hr`, { comments })
  },
  reject(uuid: string, reason: string) {
    return http.post(`/vacations/${uuid}/reject`, { reason })
  },
  calendar(year: number, month: number) {
    return http.get('/vacations/calendar', { params: { year, month } })
  },
  entitlements(employeeId?: number) {
    return http.get('/vacations/entitlements', { params: { employee_id: employeeId } })
  },
}
