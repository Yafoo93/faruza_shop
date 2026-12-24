import React, { useState } from "react";
import LowStockAlert from "./components/LowStockAlert";
import OfflineNotice from "./components/OfflineNotice";
import Audit from "./pages/Audit";
import Customers from "./pages/Customers";
import Categories from "./pages/Categories";
import Dashboard from "./pages/Dashboard";
import Inventory from "./pages/Inventory";
import Login from "./pages/Login";
import POS from "./pages/POS";
import ProductList from "./pages/Products";
import Reports from "./pages/Reports";
import RestockProduct from "./pages/RestockProduct";
import Sales from "./pages/Sales";
import Users from "./pages/Users";

function App() {
  const [user, setUser] = useState(null);
  const [activeView, setActiveView] = useState("pos");
  const [menuOpen, setMenuOpen] = useState(false);
  const [productsVersion, setProductsVersion] = useState(0);

  function handleLogin(nextUser) {
    setUser(nextUser);
    setActiveView(nextUser.role === "admin" ? "dashboard" : "pos");
  }

  function navigate(view) {
    setActiveView(view);
    setMenuOpen(false);
    window.scrollTo(0, 0);
  }

  if (!user) return <Login onLogin={handleLogin} />;

  const isAdmin = user.role === "admin";
  const refreshProducts = () => setProductsVersion((version) => version + 1);
  const logout = () => {
    setMenuOpen(false);
    localStorage.removeItem("token");
    setUser(null);
  };

  return (
    <div className="app-shell">
      <aside className={menuOpen ? "sidebar menu-open" : "sidebar"}>
        <div className="sidebar-header">
          <div>
            <p className="eyebrow">F mart</p>
            <h1>Stock Desk</h1>
          </div>
          <button
            aria-controls="main-navigation sidebar-account"
            aria-expanded={menuOpen}
            className="mobile-menu-button"
            onClick={() => setMenuOpen((open) => !open)}
            type="button"
          >
            {menuOpen ? "Close menu" : "Menu"}
          </button>
        </div>

        <nav className="side-nav" id="main-navigation" aria-label="Main navigation">
          {isAdmin && (
            <button
              className={activeView === "dashboard" ? "active" : ""}
              onClick={() => navigate("dashboard")}
            >
              Dashboard
            </button>
          )}
          <button
            className={activeView === "pos" ? "active" : ""}
            onClick={() => navigate("pos")}
          >
            Cart
          </button>
          <button
            className={activeView === "products" ? "active" : ""}
            onClick={() => navigate("products")}
          >
            Products
          </button>
          <button
            className={activeView === "sales" ? "active" : ""}
            onClick={() => navigate("sales")}
          >
            Sales
          </button>
          <button className={activeView === "categories" ? "active" : ""} onClick={() => navigate("categories")} type="button">
            Categories
          </button>
          {isAdmin && (
            <button
              className={activeView === "customers" ? "active" : ""}
              onClick={() => navigate("customers")}
            >
              Customers
            </button>
          )}
          {isAdmin && (
            <button
              className={activeView === "inventory" ? "active" : ""}
              onClick={() => navigate("inventory")}
            >
              Inventory
            </button>
          )}
          {isAdmin && (
            <button
              className={activeView === "restock" ? "active" : ""}
              onClick={() => navigate("restock")}
            >
              Restock
            </button>
          )}
          {isAdmin && (
            <button
              className={activeView === "reports" ? "active" : ""}
              onClick={() => navigate("reports")}
            >
              Reports
            </button>
          )}
          {isAdmin && (
            <button
              className={activeView === "audit" ? "active" : ""}
              onClick={() => navigate("audit")}
            >
              Audit
            </button>
          )}
          {isAdmin && (
            <button
              className={activeView === "users" ? "active" : ""}
              onClick={() => navigate("users")}
            >
              Users
            </button>
          )}
        </nav>

        <div className="user-card" id="sidebar-account">
          <div>
            <strong>{user.name}</strong>
            <span>{user.role}</span>
          </div>
          <button className="ghost-button" onClick={logout}>
            Logout
          </button>
        </div>
      </aside>

      <main className="main-content">
        <OfflineNotice />
        {isAdmin && <LowStockAlert />}

        {activeView === "dashboard" && isAdmin && <Dashboard />}

        {activeView === "pos" && (
          <POS key={productsVersion} user={user} onSaleCompleted={refreshProducts} />
        )}

        {activeView === "products" && (
          <ProductList
            key={productsVersion}
            user={user}
            onProductsChanged={refreshProducts}
          />
        )}

        {activeView === "sales" && <Sales user={user} />}
        {activeView === "categories" && <Categories user={user} />}

        {activeView === "customers" && isAdmin && <Customers />}

        {activeView === "inventory" && isAdmin && <Inventory />}

        {activeView === "restock" && isAdmin && (
          <RestockProduct user={user} onRestocked={refreshProducts} />
        )}

        {activeView === "reports" && isAdmin && <Reports />}

        {activeView === "audit" && isAdmin && <Audit />}

        {activeView === "users" && isAdmin && <Users currentUser={user} />}
      </main>
    </div>
  );
}

export default App;
