import React, { useEffect, useState } from "react";
import { deleteCategory, getCategories, getCategoryProducts, renameCategory } from "../services/categories";

export default function Categories({ user }) {
  const [categories, setCategories] = useState(null);
  const [selectedId, setSelectedId] = useState(null);
  const [products, setProducts] = useState(null);
  const [name, setName] = useState("");
  const [error, setError] = useState("");
  const [saving, setSaving] = useState(false);
  const selected = categories?.find((category) => category.id === selectedId);
  const isAdmin = user.role === "admin";

  useEffect(() => {
    getCategories()
      .then(({ data }) => setCategories(data))
      .catch(() => {
        setCategories([]);
        setError("Could not load categories.");
      });
  }, []);

  useEffect(() => {
    if (selectedId === null) return undefined;
    let current = true;
    getCategoryProducts(selectedId)
      .then(({ data }) => { if (current) setProducts(data); })
      .catch(() => { if (current) setError("Could not load products in this category."); });
    return () => { current = false; };
  }, [selectedId]);

  function select(category) {
    if (selectedId === category.id) return;
    setError("");
    setProducts(null);
    setSelectedId(category.id);
    setName(category.name);
  }

  async function save(event) {
    event.preventDefault();
    setSaving(true);
    setError("");
    try {
      const { data } = await renameCategory(selectedId, name.trim());
      setCategories((items) => items.map((item) => item.id === data.id ? data : item)
        .sort((a, b) => a.name.localeCompare(b.name)));
      setName(data.name);
    } catch (err) {
      setError(err.response?.data?.errors?.name?.[0] || err.response?.data?.message || "Could not rename category.");
    } finally {
      setSaving(false);
    }
  }

  async function remove() {
    if (!window.confirm(`Delete the empty category "${selected.name}"?`)) return;
    setSaving(true);
    setError("");
    try {
      await deleteCategory(selectedId);
      setCategories((items) => items.filter((item) => item.id !== selectedId));
      setSelectedId(null);
    } catch (err) {
      setError(err.response?.data?.message || "Could not delete category.");
    } finally {
      setSaving(false);
    }
  }

  return (
    <div className="page-stack">
      <section className="page-header"><h2>Categories</h2></section>
      {error && <p className="form-error" role="alert">{error}</p>}
      <section className="panel">
        {categories === null && <p>Loading categories…</p>}
        {categories?.length === 0 && !error && <p>No categories yet.</p>}
        {categories?.map((category) => (
          <div className="compact-list-row" key={category.id}>
            <strong>{category.name}</strong>
            <button className="ghost-button" type="button" disabled={saving || selectedId === category.id}
              onClick={() => select(category)}>
              {selectedId === category.id ? "Selected" : "View products"}
            </button>
          </div>
        ))}
      </section>
      {selected && (
        <section className="panel">
          <h3>{selected.name}</h3>
          {isAdmin && (
            <form className="category-create-form" onSubmit={save}>
              <label>Category name
                <input value={name} maxLength={100} required onChange={(event) => setName(event.target.value)} />
              </label>
              <button className="primary-button" disabled={saving || !name.trim() || name.trim() === selected.name} type="submit">
                Save name
              </button>
            </form>
          )}
          {products === null && !error && <p>Loading products…</p>}
          {products?.length === 0 && <p>No products in this category.</p>}
          {products?.length > 0 && (
            <div className="table-wrap">
              <table className="data-table">
                <thead><tr><th>Product</th><th>SKU</th><th>Stock</th><th>Price</th></tr></thead>
                <tbody>
                  {products.map((product) => (
                    <tr key={product.id}>
                      <td>{product.name}{product.archived_at && <small className="subtext">Archived</small>}</td>
                      <td>{product.sku}</td><td>{product.stock_qty}</td>
                      <td>GHS {Number(product.selling_price).toFixed(2)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
          {isAdmin && products?.length === 0 && (
            <button className="danger-button" type="button" disabled={saving} onClick={remove}>Delete empty category</button>
          )}
        </section>
      )}
    </div>
  );
}
