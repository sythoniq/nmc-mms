import App from '../App.jsx'
import Register from '../components/User/Register.jsx'
import Login from '../components/User/Login.jsx'

const routes = [
	{
		path: '/',
		element: <App />,
		children: [
			{
				path: "/register",
				element: <Register />
			},
			{
				path: "/login",
				element: <Login />
			}
		]
	}
]

export default routes;
