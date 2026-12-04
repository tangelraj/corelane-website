import Header from "../components/Header";

import Hero from "../components/Hero";

import ServiceBenefits from "../components/ServiceBenefits";

import Services from "../components/Services";

import Products from "../components/Products";

import About from "../components/About";

import Featured from "../components/Featured";

import Solutions from "../components/Solutions";

import CustomSetup from "../components/CustomSetup";

import Promotion from "../components/Promotion";

import Reviews from "../components/Reviews";

import Contact from "../components/Contact";

import Footer from "../components/Footer";


export default function Home() {

    return (

        <>

            <Header />

            <main>

                <Hero />

                <ServiceBenefits />

                <Services />

                <Products />

                <About />

                <Featured />

                <Solutions />


                <CustomSetup />


                <Promotion />

                <Reviews />


                {/* Contact Section */}

                <Contact />

                {/* Footer Section */}

                <Footer />

            </main>

        </>

    );

}