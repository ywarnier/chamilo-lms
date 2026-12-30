const manageCrumb = { label: "Manage", route: { name: "SisManage" } }
const peopleCrumb = { label: "People management", route: { name: "SisManagePeople" } }
const reportsCrumb = { label: "Reports", route: { name: "SisManageReports" } }

export default {
  path: "/sis",
  name: "sis",
  meta: {
    requiresAuth: true,
    requiresSis: true,
    requiresSisManager: true,
    showBreadcrumb: true,
    breadcrumb: "Manage",
  },
  component: () => import("../views/sis/SisLayout.vue"),
  children: [
    {
      name: "SisManage",
      path: "",
      meta: { breadcrumb: "" },
      component: () => import("../views/sis/ManageDashboard.vue"),
    },
    {
      name: "SisManagePeople",
      path: "people",
      meta: { breadcrumb: "People management", breadcrumbParents: [manageCrumb] },
      component: () => import("../views/sis/PeopleHome.vue"),
    },
    {
      name: "SisPersonCreate",
      path: "people/new",
      meta: { breadcrumb: "Create", breadcrumbParents: [manageCrumb, peopleCrumb] },
      component: () => import("../views/sis/PersonForm.vue"),
    },
    {
      name: "SisPersonView",
      path: "people/:id",
      meta: { breadcrumb: "View", breadcrumbParents: [manageCrumb, peopleCrumb] },
      component: () => import("../views/sis/PersonView.vue"),
    },
    {
      name: "SisPersonEdit",
      path: "people/:id/edit",
      meta: { breadcrumb: "Edit", breadcrumbParents: [manageCrumb, peopleCrumb] },
      component: () => import("../views/sis/PersonForm.vue"),
    },
    {
      name: "SisClassCreate",
      path: "people/classes/new",
      meta: { breadcrumb: "Create", breadcrumbParents: [manageCrumb, peopleCrumb] },
      component: () => import("../views/sis/ClassForm.vue"),
    },
    {
      name: "SisClassView",
      path: "people/classes/:id",
      meta: { breadcrumb: "View", breadcrumbParents: [manageCrumb, peopleCrumb] },
      component: () => import("../views/sis/ClassView.vue"),
    },
    {
      name: "SisClassEdit",
      path: "people/classes/:id/edit",
      meta: { breadcrumb: "Edit", breadcrumbParents: [manageCrumb, peopleCrumb] },
      component: () => import("../views/sis/ClassForm.vue"),
    },
    {
      name: "SisManageReports",
      path: "reports",
      meta: { breadcrumb: "Reports", breadcrumbParents: [manageCrumb] },
      component: () => import("../views/sis/ReportsHome.vue"),
    },
    {
      name: "SisReportHeadcount",
      path: "reports/headcount",
      meta: { breadcrumb: "Pupil headcount", breadcrumbParents: [manageCrumb, reportsCrumb] },
      component: () => import("../views/sis/HeadcountReport.vue"),
    },
    {
      name: "SisReportAttendance",
      path: "reports/attendance",
      meta: { breadcrumb: "Attendance summary", breadcrumbParents: [manageCrumb, reportsCrumb] },
      component: () => import("../views/sis/AttendanceReport.vue"),
    },
    {
      name: "SisManageSalaries",
      path: "salaries",
      meta: {
        breadcrumb: "Staff salaries",
        breadcrumbParents: [manageCrumb],
        requiresSisSalaries: true,
      },
      component: () => import("../views/sis/ManageSection.vue"),
      props: { section: "salaries" },
    },
    {
      name: "SisManageCosts",
      path: "costs",
      meta: { breadcrumb: "Training costs", breadcrumbParents: [manageCrumb] },
      component: () => import("../views/sis/ManageSection.vue"),
      props: { section: "costs" },
    },
    {
      name: "SisManagePlanning",
      path: "planning",
      meta: { breadcrumb: "Training planning", breadcrumbParents: [manageCrumb] },
      component: () => import("../views/sis/ManageSection.vue"),
      props: { section: "planning" },
    },
  ],
}
