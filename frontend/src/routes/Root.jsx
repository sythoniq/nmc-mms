import { Navigate } from "react-router";
import App from "../App.jsx";
import Login from "../components/User/Login.jsx";
import Register from "../components/User/Register.jsx";
import DashboardPage from "../pages/DashboardPage.jsx";
import DowntimePage from "../pages/DowntimePage.jsx";
import MachineDetailPage from "../pages/MachineDetailPage.jsx";
import MachinesPage from "../pages/MachinesPage.jsx";
import MaintenancePage from "../pages/MaintenancePage.jsx";
import RequestsPage from "../pages/RequestsPage.jsx";
import UsersPage from "../pages/UsersPage.jsx";
import UserEdit from "../pages/UserEdit.jsx"

/**
 * Application route tree connecting the shared App shell to public auth routes
 * and all core Phase 1 MMS pages.
 */
const routes = [
  {
    path: "/",
    element: <App />,
    children: [
      { index: true, element: <Navigate to="/dashboard" replace /> },
      { path: "login", element: <Login /> },
      { path: "register", element: <Register /> },
      { path: "dashboard", element: <DashboardPage /> },
      { path: "machines", element: <MachinesPage /> },
      { path: "machines/:assetNumber", element: <MachineDetailPage /> },
      { path: "maintenance", element: <MaintenancePage /> },
      { path: "requests", element: <RequestsPage /> },
      { path: "downtime", element: <DowntimePage /> },
      { path: "users", element: <UsersPage /> },
			{ path: "user/:userId", element: <UserEdit /> }
    ],
  },
];

export default routes;
