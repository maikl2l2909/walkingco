import React, {useEffect, useRef} from 'react';

const LazyImage = ({observer, src, alt, isThumbnail}) => {
  const imageEl = useRef(null);
  useEffect(() => {
    const {current} = imageEl;

    if (observer) {
      observer.observe(current);
    }

    return () => {
      if (observer)
        observer.unobserve(current);
    }
  }, [observer]);

  const thumbnail = (
    <span className="Polaris-Thumbnail Polaris-Thumbnail--sizeMedium">
      { src ? <img
        ref={imageEl}
        data-src={src}
        alt={alt}
        className="Polaris-Thumbnail__Image"
      /> : <img ref={imageEl} data-src="/images/no_img.png" alt="No image" className="Polaris-Thumbnail__Image" /> }
    </span>
  );

  const image = <img ref={imageEl} src="/images/no-img2.png" data-src={src} alt={alt} />;
  return isThumbnail ? thumbnail : image;
};

LazyImage.defaultProps = {
  isThumbnail: true,
};

export default LazyImage;