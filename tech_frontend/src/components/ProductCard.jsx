
import { useState, useEffect } from "react";

import {
    ArrowRight,
    Package,
} from "lucide-react";


export default function ProductCard({ product }) {


    const [imageError, setImageError] =
        useState(false);


    useEffect(() => {

        setImageError(false);

    }, [product.image]);


    return (

        <article className="product-card">


            {/* Product Image */}

            <div className="product-image-wrapper">

                {product.image && !imageError ? (

                    <img

                        src={product.image}

                        alt={product.name}

                        className="product-image"

                        loading="lazy"

                        onError={() => setImageError(true)}

                    />

                ) : (

                    <div className="product-image-placeholder">

                        <Package

                            size={55}

                            strokeWidth={1.3}

                        />

                        <span>

                            Image unavailable

                        </span>

                    </div>

                )}

            </div>


            {/* Product Content */}

            <div className="product-content">

                <h3 className="product-name">

                    {product.name}

                </h3>


                {product.description && (

                    <p className="product-description">

                        {product.description}

                    </p>

                )}


                {/* Enquiry Button */}

                {product.buttonText &&
                 product.buttonLink && (

                    <a

                        href={product.buttonLink}

                        className="product-button"

                    >

                        {product.buttonText}

                        <ArrowRight size={14} />

                    </a>

                )}

            </div>

        </article>

    );

}
