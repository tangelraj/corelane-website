
import { useEffect } from "react";

import ProductCard from "./ProductCard";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/products.css";


// ==========================================
// PRODUCTS COMPONENT
// ==========================================

export default function Products() {


    // ======================================
    // FETCH PRODUCTS API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("products.php");


    // ======================================
    // SECTION CONTENT
    // ======================================

    const section = data?.section ?? null;


    // ======================================
    // ACTIVE CATEGORIES
    // ======================================

    const categories = Array.isArray(data?.categories)

        ? data.categories.filter(
            category =>
                Number(category.is_active ?? 1) === 1
        )

        : [];


    const activeCategoryIds = new Set(

        categories.map(category =>
            String(category.id)
        )

    );


    // ======================================
    // ACTIVE PRODUCTS
    // ======================================

    const products = Array.isArray(data?.products)

        ? data.products

            .filter(product => {

                const isActive =
                    Number(product.is_active ?? 1) === 1;

                const categoryActive =

                    product.category_id == null ||

                    activeCategoryIds.has(
                        String(product.category_id)
                    );

                return isActive && categoryActive;

            })

            .sort((a, b) =>

                Number(a.display_order ?? 0) -
                Number(b.display_order ?? 0)

                ||

                Number(a.id) - Number(b.id)

            )

            .map(product => ({

                id: product.id,

                name: product.name,

                description:
                    product.short_description ||
                    product.description ||
                    "",

                image: getImageUrl(
                    product.image,
                    ""
                ),

                buttonText:
                    product.button_text ?? "Enquire Now",

                buttonLink:
                    product.button_link ?? "#contact",

                categoryId: product.category_id,

                categoryName: product.category_name,

                slug: product.slug,

                brand: product.brand,

                modelNumber: product.model_number,

                specifications: product.specifications,

                price: product.price,

                badgeText: product.badge_text,

            }))

        : [];


    // ======================================
    // ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error("Products API:", error);

        }

    }, [error]);


    // ======================================
    // LOADING STATE
    // ======================================

    if (loading) {

        return (

            <section
                className="products-section"
                id="products"
            >

                <div className="container">

                    <p className="products-loading">

                        Loading products...

                    </p>

                </div>

            </section>

        );

    }


    // ======================================
    // ERROR STATE
    // ======================================

    if (error) {

        return (

            <section
                className="products-section"
                id="products"
            >

                <div className="container">

                    <p className="products-empty">

                        Products are temporarily unavailable.

                    </p>

                </div>

            </section>

        );

    }


    // ======================================
    // SECTION VISIBILITY
    // ======================================

    if (
        !section ||
        Number(section.is_active ?? 1) === 0
    ) {

        return null;

    }


    // ======================================
    // PRODUCTS DESIGN
    // ======================================

    return (

        <section
            className="products-section"
            id="products"
        >

            <div className="container products-container">


                {/* Section Heading */}

                <div className="products-heading">

                    {section.badge_text && (

                        <span className="products-badge">

                            {section.badge_text}

                        </span>

                    )}


                    <h2 className="products-title">

                        {section.title}

                        {section.highlighted_title && (

                            <>

                                <br />

                                <span>

                                    {section.highlighted_title}

                                </span>

                            </>

                        )}

                    </h2>


                    {section.description && (

                        <p className="products-subtitle">

                            {section.description}

                        </p>

                    )}

                </div>


                {/* Product Grid */}

                {products.length > 0 ? (

                    <div className="products-grid">

                        {products.map(product => (

                            <ProductCard

                                key={product.id}

                                product={product}

                            />

                        ))}

                    </div>

                ) : (

                    <div className="products-empty">

                        No products are currently available.

                    </div>

                )}

            </div>

        </section>

    );

}
