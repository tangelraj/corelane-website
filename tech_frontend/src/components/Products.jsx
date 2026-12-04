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
    // FETCH API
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
    // DYNAMIC PRODUCT CATEGORIES
    // ======================================

    const categories = Array.isArray(data?.categories)

        ? data.categories

            .filter(category =>

                Number(category.is_active ?? 1) === 1

            )

            .sort((a, b) =>

                Number(a.display_order ?? 0) -
                Number(b.display_order ?? 0)

                ||

                Number(a.id) - Number(b.id)

            )

            .map(category => ({

                id: category.id,

                name: category.name,

                slug: category.slug,

                description:
                    category.description || "",

                image: getImageUrl(
                    category.image,
                    ""
                ),

                buttonText: "Enquire Now",

                buttonLink: "#contact",

            }))

        : [];


    // ======================================
    // ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error(
                "Products API:",
                error
            );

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

                <div className="container products-container">

                    <p className="products-loading">

                        Loading product categories...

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

                <div className="container products-container">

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
        Number(section.is_active ?? 1) !== 1
    ) {

        return null;

    }


    // ======================================
    // PRODUCTS SECTION DESIGN
    // ======================================

    return (

        <section
            className="products-section"
            id="products"
        >

            <div className="container products-container">


                {/* SECTION HEADING */}

                <div className="products-heading">


                    {/* BADGE */}

                    {section.badge_text && (

                        <span className="products-badge">

                            {section.badge_text}

                        </span>

                    )}


                    {/* TITLE */}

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


                    {/* DESCRIPTION */}

                    {section.description && (

                        <p className="products-subtitle">

                            {section.description}

                        </p>

                    )}

                </div>


                {/* DYNAMIC CATEGORY GRID */}

                {categories.length > 0 ? (

                    <div className="products-grid">

                        {categories.map(category => (

                            <ProductCard

                                key={category.id}

                                product={category}

                            />

                        ))}

                    </div>

                ) : (

                    <div className="products-empty">

                        No product categories are currently available.

                    </div>

                )}

            </div>

        </section>

    );

}