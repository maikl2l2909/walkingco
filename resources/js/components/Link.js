import React from 'react';
import { Link as RouterLink } from 'react-router-dom';

const Link = function ({url,external, children, ...rest}) {
  if(external){
    return <a className="Polaris-Link" href={url} target="_blank">{children}</a>;
  }else{
    return <RouterLink to={url} {...rest}>{children}</RouterLink>;
  }
};
export default Link;