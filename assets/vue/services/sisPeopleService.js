import baseService from "./baseService"

export default {
  listPeople(params) {
    return baseService.get("/sis-data/people", params)
  },
  getPerson(id) {
    return baseService.get(`/sis-data/people/${id}`)
  },
  createPerson(payload) {
    return baseService.post("/sis-data/people", payload)
  },
  updatePerson(id, payload) {
    return baseService.put(`/sis-data/people/${id}`, payload)
  },
  deletePerson(id) {
    return baseService.delete(`/sis-data/people/${id}`)
  },
  listGuardians(params) {
    return baseService.get("/sis-data/guardians", params)
  },
  createGuardian(payload) {
    return baseService.post("/sis-data/guardians", payload)
  },
  deleteGuardian(id) {
    return baseService.delete(`/sis-data/guardians/${id}`)
  },
  listClasses(params) {
    return baseService.get("/sis-data/classes", params)
  },
  getClass(id) {
    return baseService.get(`/sis-data/classes/${id}`)
  },
  createClass(payload) {
    return baseService.post("/sis-data/classes", payload)
  },
  updateClass(id, payload) {
    return baseService.put(`/sis-data/classes/${id}`, payload)
  },
  addClassMember(id, payload) {
    return baseService.post(`/sis-data/classes/${id}/members`, payload)
  },
  removeClassMember(id, userId) {
    return baseService.delete(`/sis-data/classes/${id}/members/${userId}`)
  },
  searchUsers(params) {
    return baseService.get("/sis-data/users", params)
  },
  listOrganisations(params) {
    return baseService.get("/sis-data/organisations", params)
  },
  createOrganisation(payload) {
    return baseService.post("/sis-data/organisations", payload)
  },
  headcount(params) {
    return baseService.get("/sis-data/reports/headcount", params)
  },
  attendance(params) {
    return baseService.get("/sis-data/reports/attendance", params)
  },
}
