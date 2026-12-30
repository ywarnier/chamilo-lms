const manageCrumb = { label: "Manage", route: { name: "SisManage" } }

export default {
  path: "/manage",
  name: "sis",
  meta: {
    requiresAuth: true,
    requiresAdmin: true,
    requiresSis: true,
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
      component: () => import("../views/sis/ManageSection.vue"),
      props: { section: "people" },
    },
    {
      name: "SisManageSalaries",
      path: "salaries",
      meta: { breadcrumb: "Staff salaries", breadcrumbParents: [manageCrumb] },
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
