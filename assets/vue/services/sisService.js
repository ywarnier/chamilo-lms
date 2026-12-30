import baseService from "./baseService"

export default {
  getDashboard() {
    return baseService.get("/manage-data")
  },
}
